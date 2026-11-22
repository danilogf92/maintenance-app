<?php

namespace Tests\Feature;

use App\Modules\DataManagement\Jobs\RunDataOperation;
use App\Modules\DataManagement\Operations\{OperationReport, StartOperation};
use App\Modules\TechnicalReports\Actions\CaptureReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Queue, Storage};
use Tests\Support\WorkflowFixture;
use Tests\TestCase;

class DirectSeedTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture;

    protected function setUp(): void
    {
        parent::setUp(); $this->bootWorkflow(); Storage::fake('local'); Storage::fake('public');
        config(['data-management.protected_admin_path' => Storage::disk('local')->path('data-management/protected.json'),
            'data-management.source_root' => '/source-not-needed-for-seed']);
        app(\App\Modules\DataManagement\Operations\ProtectedAccount::class)->save($this->admin->id);
    }

    private function executeSeed()
    {
        Queue::fake(); $run = app(StartOperation::class)->execute('seed');
        app()->call([new RunDataOperation($run->id), 'handle']);
        $this->actingAs($this->admin->fresh());
        return $run->fresh();
    }

    public function test_seed_creates_native_related_data_directly_without_source_or_zip(): void
    {
        $run = $this->executeSeed();
        $this->assertSame('completed', $run->status, json_encode($run->issues));
        foreach (['equipment' => 3, 'tickets' => 3, 'services' => 3, 'activities' => 6,
            'technical_reports' => 3, 'service_components' => 3, 'service_recommendations' => 3, 'maintenance_contracts' => 2, 'maintenance_plans' => 3,
            'maintenance_visits' => 12, 'maintenance_protocols' => 1, 'maintenance_protocol_steps' => 2,
            'service_protocol_applications' => 3] as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->assertSame('direct', $run->context['seed_mode']);
        $this->assertTrue(app(OperationReport::class)->payload($run)['database_modified']);
        $this->assertGreaterThan(0, $run->summary['equipment']['created']);
        Storage::disk('local')->assertMissing('data-management/operations/'.$run->id.'/seed.zip');
        $this->assertDatabaseCount('received_equipment', 0);
        $this->assertDatabaseCount('ninox_service_imports', 0);
        $report = \App\Modules\TechnicalReports\Models\TechnicalReport::where('code', 'SEED-IT-1')->firstOrFail();
        $this->assertNotEmpty($report->snapshot['data']['equipment']['name']);
        $this->assertCount(1, $report->snapshot['data']['components']);
    }

    public function test_repeating_seed_preserves_edits_and_reports_existing_instead_of_duplicates(): void
    {
        $this->executeSeed();
        DB::table('equipment')->where('code', 'SEED-EQ-1')->update(['name' => 'Nombre editado por el usuario']);
        $before = DB::table('equipment')->count();
        $run = $this->executeSeed();
        $this->assertSame('completed', $run->status, json_encode($run->issues));
        $this->assertSame($before, DB::table('equipment')->count());
        $this->assertSame(0, $run->summary['equipment']['created']);
        $this->assertSame(3, $run->summary['equipment']['existing']);
        $this->assertDatabaseHas('equipment', ['code' => 'SEED-EQ-1', 'name' => 'Nombre editado por el usuario']);
        $this->assertFalse(app(OperationReport::class)->payload($run)['database_modified']);
    }

    public function test_real_records_and_protected_account_remain_unchanged(): void
    {
        $real = $this->workflow(); $owner = $this->admin->fresh()->getRawOriginal();
        $this->executeSeed();
        $this->assertSame($owner, $this->admin->fresh()->getRawOriginal());
        $this->assertDatabaseHas('equipment', ['id' => $real['equipment']->id, 'name' => 'Monitor técnico']);
        $this->assertSame(1, \App\Models\User::role('SuperAdmin')->count());
        $this->assertSame(3, DB::table('users')->where('email', 'like', 'seed.%@example.test')->where('is_active', false)->count());
    }

    public function test_failure_during_report_capture_rolls_back_all_seed_business_data(): void
    {
        $this->mock(CaptureReport::class, function ($mock) {
            $mock->shouldReceive('execute')->once()->andThrow(new \RuntimeException('Injected report failure'));
        });
        $run = $this->executeSeed();
        $this->assertSame('failed', $run->status);
        foreach (['clients', 'equipment', 'tickets', 'maintenance_contracts', 'maintenance_protocols'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseCount('users', 1);
        $this->assertSame([], $run->summary);
        $this->assertFalse(app(OperationReport::class)->payload($run)['database_modified']);
    }

    public function test_new_seed_is_not_removed_by_the_legacy_demo_cleanup(): void
    {
        $this->executeSeed();
        app(\App\Modules\DataReview\Actions\RemoveDemonstrationData::class)->execute();
        $this->assertDatabaseHas('equipment', ['code' => 'SEED-EQ-1']);
        $this->assertDatabaseHas('services', ['code' => 'SEED-SV-1']);
        $this->assertDatabaseHas('users', ['email' => 'seed.admin@example.test']);
    }
    public function test_erase_removes_seed_components_and_recommendations_without_losing_owner(): void
    {
        $this->executeSeed();
        Queue::fake(); $run = app(StartOperation::class)->execute('erase', 'BORRAR DATOS');
        app()->call([new RunDataOperation($run->id), 'handle']);
        $this->assertSame('completed', $run->fresh()->status, json_encode($run->fresh()->issues));
        $this->assertDatabaseCount('service_components', 0); $this->assertDatabaseCount('service_recommendations', 0);
        $this->assertDatabaseCount('users', 1); $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

}
