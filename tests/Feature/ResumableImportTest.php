<?php

namespace Tests\Feature;

use App\Modules\DataManagement\Jobs\ProcessImportBatch;
use App\Modules\DataManagement\Batch\ResumeImport;
use App\Modules\DataManagement\Operations\ImportRows;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Storage};
use Tests\Support\{WorkflowFixture, ImportBatchFixture};
use Tests\TestCase;

class ResumableImportTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture, ImportBatchFixture;
    protected function setUp(): void { parent::setUp(); $this->bootBatchImport(); }

    private function clients(int $count = 45): void
    {
        $this->putSource('A', array_map(fn ($id) => ['ninox_table' => 'A', 'ninox_id' => (string) $id,
            'client_name_or_business_name' => 'Cliente '.$id], range(1, $count)));
    }

    public function test_each_job_commits_twenty_records_and_stale_replays_do_nothing(): void
    {
        $this->clients(); $run = $this->beginImport(); $this->assertDatabaseCount('clients', 0);
        app()->call([new ProcessImportBatch($run->id, 0), 'handle']);
        $this->assertDatabaseCount('clients', 20); $this->assertSame(20, $run->fresh()->context['batch']['processed']);
        app()->call([new ProcessImportBatch($run->id, 0), 'handle']);
        $this->assertDatabaseCount('clients', 20); $this->assertSame(1, $run->fresh()->context['batch']['sequence']);
        $finished = $this->drainImport($run);
        $this->assertDatabaseCount('clients', 45); $this->assertSame(45, $finished->summary['clients']['created']);
        $this->assertSame(3, $finished->context['batch']['completed_batches']);
    }

    public function test_failure_preserves_checkpoint_and_resume_uses_frozen_records_without_duplicates(): void
    {
        $this->clients(); $run = $this->beginImport();
        app()->call([new ProcessImportBatch($run->id, 0), 'handle']);
        $this->mock(ImportRows::class, function ($mock) { $mock->shouldReceive('execute')->once()->andReturnUsing(function () {
            DB::table('clients')->insert(['code'=>'ROLLBACK-CHECK', 'name'=>'No debe persistir', 'created_at'=>now(), 'updated_at'=>now()]);
            throw new \RuntimeException('Simulated interruption');
        }); });
        app()->call([new ProcessImportBatch($run->id, 1), 'handle']);
        $this->assertSame('failed', $run->fresh()->status); $this->assertDatabaseCount('clients', 20);
        $this->assertSame(20, $run->fresh()->summary['clients']['created']);
        $this->assertDatabaseMissing('clients', ['code'=>'ROLLBACK-CHECK']);
        Storage::disk('local')->assertExists('data-management/operations/'.$run->id.'/input/manifest.json');
        $this->app->instance(ImportRows::class, new ImportRows);
        $this->clients(1); // Change the external source after preparation; resume must use its saved input.
        $this->actingAs($this->admin); app(ResumeImport::class)->execute($run->id);
        $finished = $this->drainImport($run);
        $this->assertDatabaseCount('clients', 45); $this->assertDatabaseHas('clients', ['name' => 'Cliente 45']);
        $this->assertSame(45, $finished->summary['clients']['created']);
        $this->assertContains('interruption_resumed', array_column($finished->issues, 'code'));
    }

    public function test_resume_does_not_allow_a_regular_administrator(): void
    {
        $this->clients(); $run = $this->beginImport(); (new ProcessImportBatch($run->id, 0))->failed(new \RuntimeException('stop'));
        $other = \App\Models\User::factory()->create(); $other->assignRole('Administrador'); $this->actingAs($other);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(ResumeImport::class)->execute($run->id);
    }

    public function test_preparation_does_not_copy_attachment_bytes_and_skips_full_exports(): void
    {
        $this->clients(1);
        Storage::disk('source')->put('A/DataSanitized/files/photo/1/test.bin', 'original');
        Storage::disk('source')->put('DataFull/Bad/DataSanitized/records.jsonl', 'invalid');
        $run = $this->beginImport();
        $this->assertSame(1, $run->context['batch']['total']);
        Storage::disk('local')->assertMissing('data-management/operations/'.$run->id.'/input/A/files/photo/1/test.bin');
        $this->drainImport($run);
    }

    public function test_equipment_scope_skips_unrelated_sources_and_uses_the_existing_queue(): void
    {
        $this->clients(1);
        $this->putSource('C', [['ninox_table' => 'C', 'ninox_id' => '493', 'main_component' => 'APOLLO',
            'equipment_img' => [], 'signature' => [], 'report_pdf' => []]]);
        Storage::disk('source')->put('K/DataSanitized/records.jsonl', '{"ninox_table":"K","ninox_id":"1"}'."\ninvalid payload");
        $run = app(\App\Modules\DataManagement\Operations\StartOperation::class)->execute('import', equipmentOnly: true);
        app()->call([new \App\Modules\DataManagement\Jobs\RunDataOperation($run->id), 'handle']);
        $this->assertSame(2, $run->fresh()->context['batch']['total']);
        $finished = $this->drainImport($run);
        $this->assertSame(1, $finished->summary['equipment']['created']);
        $this->assertArrayNotHasKey('services', $finished->summary);
        $this->assertNotContains('source_invalid', array_column($finished->issues, 'code'));
    }

    public function test_authorization_is_checked_again_between_batches(): void
    {
        $this->clients(); $run = $this->beginImport();
        app()->call([new ProcessImportBatch($run->id, 0), 'handle']);
        $this->admin->update(['is_active' => false]);
        app()->call([new ProcessImportBatch($run->id, 1), 'handle']);
        $this->assertSame('failed', $run->fresh()->status); $this->assertDatabaseCount('clients', 20);
    }
    public function test_busy_lock_reschedules_without_failing_or_changing_progress(): void
    {
        $this->clients(1); $run = $this->beginImport();
        $lock = \Illuminate\Support\Facades\Cache::lock('data-management-operation-running', 1000);
        $this->assertTrue($lock->get());
        app()->call([new ProcessImportBatch($run->id, 0), 'handle']);
        $this->assertDatabaseCount('clients', 0); $this->assertNull($run->fresh()->finished_at);
        \Illuminate\Support\Facades\Queue::assertPushed(ProcessImportBatch::class, fn ($job) => $job->delay === 15);
        $lock->release(); $this->drainImport($run); $this->assertDatabaseCount('clients', 1);
    }

    public function test_resume_rejects_an_input_from_another_version(): void
    {
        $this->clients(1); $run = $this->beginImport();
        (new ProcessImportBatch($run->id, 0))->failed(new \RuntimeException('stop'));
        $run->update(['version' => '0.0.0']); $this->actingAs($this->admin);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(ResumeImport::class)->execute($run->id);
    }

    public function test_an_erase_invalidates_an_older_failed_checkpoint(): void
    {
        $this->clients(); $run = $this->beginImport();
        app()->call([new ProcessImportBatch($run->id, 0), 'handle']);
        (new ProcessImportBatch($run->id, 1))->failed(new \RuntimeException('stop'));
        $this->actingAs($this->admin);
        $erase = app(\App\Modules\DataManagement\Operations\StartOperation::class)->execute('erase', 'BORRAR DATOS');
        app()->call([new \App\Modules\DataManagement\Jobs\RunDataOperation($erase->id), 'handle']);
        $this->assertDatabaseCount('clients', 0); $this->actingAs($this->admin->fresh());
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(ResumeImport::class)->execute($run->id);
    }

    public function test_contract_conflicts_keep_associated_equipment_pending(): void
    {
        $contract = ['ninox_table'=>'D','ninox_id'=>'10','contract_code'=>'C-10','contract_name'=>'Contrato original'];
        $this->putSource('D', [$contract]); $this->drainImport($this->beginImport());
        $contract['contract_name'] = 'Contrato cambiado';
        $this->putSource('D', [$contract]);
        $this->putSource('DB', [['ninox_table'=>'DB','ninox_id'=>'50','contracts_id'=>10,'equipment_id'=>1]]);
        $run = $this->drainImport($this->beginImport());
        $this->assertSame(1, $run->summary['maintenance_contracts']['conflict']);
        $this->assertSame(1, $run->summary['contract_equipment_sources']['pending']);
        $this->assertDatabaseCount('contract_equipment_sources', 0);
        $this->assertContains('contract_parent_conflict', array_column($run->issues, 'code'));
    }

    public function test_failure_callback_of_an_old_job_cannot_fail_a_newer_checkpoint(): void
    {
        $this->clients(); $run = $this->beginImport();
        app()->call([new ProcessImportBatch($run->id, 0), 'handle']);
        (new ProcessImportBatch($run->id, 0))->failed(new \RuntimeException('Stale failure'));
        $this->assertNull($run->fresh()->finished_at);
        $this->assertSame(1, $run->fresh()->context['batch']['sequence']);
        $finished = $this->drainImport($run);
        $this->assertSame(45, $finished->summary['clients']['created']);
    }

    public function test_database_queue_insert_failure_rolls_back_the_batch_and_its_checkpoint(): void
    {
        $this->clients();
        \Illuminate\Support\Facades\Queue::swap(\Illuminate\Support\Facades\Queue::getFacadeRoot()->queue);
        $run = $this->beginImport();
        $initialJobs = DB::table('jobs')->count(); $this->assertGreaterThan(0, $initialJobs);
        app()->call([new ProcessImportBatch($run->id, 0), 'handle']);
        $this->assertDatabaseCount('clients', 20); $this->assertSame($initialJobs + 1, DB::table('jobs')->count());
        DB::listen(function ($query) {
            if (str_contains(strtolower($query->sql), 'insert into "jobs"')) { throw new \RuntimeException('Queue insert failed'); }
        });
        app()->call([new ProcessImportBatch($run->id, 1), 'handle']);
        $this->assertSame('failed', $run->fresh()->status);
        $this->assertDatabaseCount('clients', 20); $this->assertSame($initialJobs + 1, DB::table('jobs')->count());
        $this->assertSame(1, $run->fresh()->context['batch']['sequence']);
        $this->assertSame(20, $run->fresh()->summary['clients']['created']);
    }

}
