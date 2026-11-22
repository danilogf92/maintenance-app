<?php

namespace Tests\Feature;

use App\Modules\Access\Models\GoogleAccount;
use App\Modules\DataManagement\Jobs\RunDataOperation;
use App\Modules\DataManagement\Operations\{OperationReport, StartOperation, UpdateResults};
use App\Modules\DataManagement\Models\{DataOperation, DataImportRun};
use App\Modules\DataManagement\Actions\CatalogImportDiagnostics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Queue, Storage};
use Tests\Support\WorkflowFixture;
use Tests\TestCase;

class DataOperationResultsTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture;

    protected function setUp(): void
    {
        parent::setUp(); $this->bootWorkflow(); Storage::fake('local');
        config(['data-management.protected_admin_path' => Storage::disk('local')->path('data-management/config/protected.json')]);
        app(\App\Modules\DataManagement\Operations\ProtectedAccount::class)->save($this->admin->id); Storage::fake('public');
    }

    public function test_legacy_report_has_real_timing_actor_and_downloadable_markdown_without_invented_version(): void
    {
        $run = DataImportRun::create(['id' => (string) \Illuminate\Support\Str::uuid(), 'status' => 'completed', 'operation' => 'catalogs',
            'requested_by' => $this->admin->id, 'package_id' => str_repeat('a', 32), 'summary' => ['clients' => ['read' => 4, 'created' => 2, 'existing' => 2]],
            'issues' => [], 'started_at' => now()->subSeconds(15), 'finished_at' => now()]);
        $path = app(CatalogImportDiagnostics::class)->create($run); $zip = new \ZipArchive; $zip->open($path);
        $summary = json_decode($zip->getFromName('summary.json'), true);
        $this->assertSame('No registrada', $summary['version']); $this->assertSame($this->admin->email, $summary['actor']);
        $this->assertSame(4, $summary['totals']['read']); $this->assertSame(15, $summary['duration_seconds']);
        $this->assertStringContainsString('Siguiente acción', $zip->getFromName('resumen.md')); $zip->close();
    }

    public function test_update_result_reader_handles_valid_json_and_rejects_forged_ids(): void
    {
        $root = base_path('.maintenance-updates/results'); $id = bin2hex(random_bytes(16));
        $directory = $root.'/'.$id; app('files')->ensureDirectoryExists($directory);
        try {
            file_put_contents($directory.'/result.json', json_encode(['id' => $id, 'status' => 'failed', 'from_version' => '11.65.0', 'to_version' => '11.66.0',
                'started_at' => '2026-10-24T08:00:00Z', 'phase' => 'migrate', 'steps' => [['label' => 'migrate', 'status' => 'failed']], 'next_action' => 'Revisar migracion']));
            $reader = app(UpdateResults::class); $this->assertNotNull(collect($reader->all())->firstWhere('id', $id));
            $zip = new \ZipArchive; $zip->open($reader->zip($id));
            $this->assertStringContainsString('11.65.0', $zip->getFromName('resumen.md')); $zip->close();
            file_put_contents($directory.'/result.json', json_encode(['id' => '../invalid', 'status' => 'completed']));
            $this->assertNull(collect($reader->all())->firstWhere('id', '../invalid'));
        } finally { app('files')->deleteDirectory($directory); }
    }

    public function test_erase_keeps_owner_google_link_and_preserves_history_but_removes_private_business_files(): void
    {
        $this->workflow(); GoogleAccount::create(['user_id' => $this->admin->id, 'subject' => 'owner-subject', 'email' => $this->admin->email]);
        Storage::disk('local')->put('ninox/services/1/file.pdf', 'fixture');
        Storage::disk('public')->put('catalog/file.png', 'fixture');
        Storage::disk('local')->put('data-management/operations/previous/resumen.md', 'previous result');
        Queue::fake(); $run = app(StartOperation::class)->execute('erase', 'BORRAR DATOS');
        app()->call([new RunDataOperation($run->id), 'handle']);
        $this->assertSame('completed', $run->fresh()->status);
        $this->assertDatabaseHas('google_accounts', ['subject' => 'owner-subject']);
        Storage::disk('local')->assertMissing('ninox/services/1/file.pdf'); Storage::disk('public')->assertMissing('catalog/file.png');
        Storage::disk('local')->assertExists('data-management/operations/previous/resumen.md');
        $this->assertSame(2, $run->fresh()->context['files']['deleted']);
    }

    public function test_erase_failure_rolls_back_business_rows_instead_of_disabling_foreign_keys(): void
    {
        $context = $this->workflow(); Queue::fake(); $run = app(StartOperation::class)->execute('erase', 'BORRAR DATOS');
        DB::listen(function ($query) { if (str_starts_with(strtolower($query->sql), 'delete from "clients"')) { throw new \RuntimeException('fixture failure'); } });
        app()->call([new RunDataOperation($run->id), 'handle']);
        $this->assertSame('failed', $run->fresh()->status);
        $this->assertDatabaseHas('services', ['id' => $context['service']->id]);
        $this->assertDatabaseHas('clients', ['id' => $context['client']->id]);
        $this->assertFalse(app(OperationReport::class)->payload($run->fresh())['database_modified']);
    }

    public function test_markdown_escapes_source_values_and_does_not_emit_raw_html_or_table_pipes(): void
    {
        $run = new DataOperation(['id' => 'fixture', 'operation' => 'import', 'status' => 'failed', 'version' => '11.66.0',
            'summary' => [], 'issues' => [['code' => 'fixture', 'message' => 'line|break']], 'context' => ['actor' => "name\nnext"]]);
        $text = app(OperationReport::class)->markdown(app(OperationReport::class)->payload($run));
        $this->assertStringContainsString('name next', $text); $this->assertStringContainsString('line/break', $text);
    }

    public function test_existing_relations_do_not_falsely_report_database_changes(): void
    {
        $run = new DataOperation(['id' => 'fixture', 'operation' => 'import', 'status' => 'completed', 'version' => '11.66.0',
            'summary' => ['services' => ['read' => 2, 'existing' => 2]], 'issues' => [],
            'context' => ['relations' => ['services_already_linked' => 2, 'tickets_existing' => 2]]]);
        $this->assertFalse(app(OperationReport::class)->payload($run)['database_modified']);
        $run->context = ['relations' => ['service_links_created' => 1]];
        $this->assertTrue(app(OperationReport::class)->payload($run)['database_modified']);
    }

    public function test_another_superadmin_cannot_accidentally_replace_the_protected_account_during_erase(): void
    {
        $this->workflow(); $ownerId = $this->admin->id;
        $operator = \App\Models\User::factory()->create(['is_active' => true]); $operator->assignRole('SuperAdmin'); $this->actingAs($operator);
        Queue::fake(); $run = app(StartOperation::class)->execute('erase', 'BORRAR DATOS');
        $this->assertSame($ownerId, $run->protected_user_id);
        app()->call([new RunDataOperation($run->id), 'handle']);
        $this->assertSame('completed', $run->fresh()->status);
        $this->assertDatabaseHas('users', ['id' => $ownerId]);
        $this->assertDatabaseMissing('users', ['id' => $operator->id]);
        $this->assertSame($operator->email, $run->fresh()->context['actor']);
    }

    public function test_protected_account_changes_invalidate_an_open_erase_confirmation(): void
    {
        $other = \App\Models\User::factory()->create(['is_active' => true]); $other->assignRole('SuperAdmin');
        $page = \Livewire\Livewire::test(\App\Modules\DataManagement\UI\DataManagementPage::class)->call('requestErase');
        app(\App\Modules\DataManagement\Operations\ProtectedAccount::class)->save($other->id);
        $page->set('confirmation', 'BORRAR DATOS')->call('confirmErase')->assertHasErrors('confirmation');
        $this->assertDatabaseCount('data_operations', 0);
    }
}
