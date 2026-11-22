<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\DataManagement\Jobs\RunDataOperation;
use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\Operations\{ApplyDatasetSeed, OperationReport, StartOperation};
use App\Modules\DataManagement\UI\DataManagementPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Crypt, DB, Queue, Storage};
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\WorkflowFixture;
use Tests\TestCase;

class DataOperationsTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture;

    protected function setUp(): void
    {
        parent::setUp(); $this->bootWorkflow(); Storage::fake('local');
        config(['data-management.protected_admin_path' => Storage::disk('local')->path('data-management/config/protected.json')]);
        app(\App\Modules\DataManagement\Operations\ProtectedAccount::class)->save($this->admin->id); Storage::fake('public'); Storage::fake('source');
        $mapping = Storage::disk('local')->path('mapping.json'); copy(base_path('data/correspondencias.json.example'), $mapping);
        config(['data-management.source_root' => Storage::disk('source')->path(''), 'data-management.mapping_path' => $mapping,
            'data-management.inventory_root' => Storage::disk('source')->path('no-inventory')]);
    }

    private function source(string $name, array $rows, string $folder = 'DataSanitized'): void
    {
        Storage::disk('source')->put($name.'/'.$folder.'/export/records.jsonl', implode("\n", array_map(fn ($row) => json_encode($row), $rows))."\n");
    }

    private function execute(string $kind, string $confirmation = ''): DataOperation
    {
        Queue::fake(); $run = app(StartOperation::class)->execute($kind, $confirmation);
        app()->call([new RunDataOperation($run->id), 'handle']);
        for ($attempt = 0; $attempt < 200 && !$run->fresh()->finished_at && isset($run->fresh()->context['batch']); $attempt++) {
            app()->call([new \App\Modules\DataManagement\Jobs\ProcessImportBatch($run->id, $run->fresh()->context['batch']['sequence']), 'handle']);
        }
        $this->actingAs($this->admin->fresh());
        return $run->fresh();
    }

    private function clients(): void
    {
        $this->source('Clientes', [['ninox_table' => 'A', 'ninox_id' => '7', 'client_name_or_business_name' => 'Cliente de fuente']]);
        $this->source('Centros_Medicos', [['ninox_table' => 'B', 'ninox_id' => '11', 'name' => 'Centro de fuente']]);
    }

    public function test_three_buttons_are_visible_and_import_is_always_queued(): void
    {
        $this->clients(); Queue::fake();
        Livewire::test(DataManagementPage::class)->assertSee('Importar datos')->assertSee('Borrar datos')->assertSee('Seed de datos')
            ->call('startOperation', 'import')->assertHasNoErrors();
        Queue::assertPushed(RunDataOperation::class, fn ($job) => $job->connection === 'database' && $job->queue === 'data-imports');
        $this->assertDatabaseCount('clients', 0); $this->assertDatabaseHas('data_operations', ['status' => 'queued']);
    }

    public function test_import_reads_actual_folder_generates_summary_and_is_idempotent(): void
    {
        $this->clients(); $first = $this->execute('import');
        $this->assertContains($first->status, ['completed', 'completed_with_observations']);
        $this->assertDatabaseHas('clients', ['name' => 'Cliente de fuente']);
        $this->assertSame(1, $first->summary['clients']['created']);
        $second = $this->execute('import'); $this->assertSame(1, $second->summary['clients']['existing']);
        $payload = app(OperationReport::class)->payload($second);
        $this->assertSame(2, $payload['totals']['read']); $this->assertNotNull($payload['duration_seconds']);
        Storage::disk('local')->assertExists('data-management/operations/'.$second->id.'/resumen.md');
        Livewire::test(DataManagementPage::class)->assertSee('Siguiente acción')->call('downloadOperation', $second->id)->assertFileDownloaded();
    }

    public function test_unmapped_sources_stay_pending_and_basic_folder_is_not_imported(): void
    {
        $this->clients();
        $this->source('Gira', [['ninox_table' => 'MF', 'ninox_id' => '1', 'name' => 'No convertido']]);
        $this->source('Otros', [['ninox_table' => 'A', 'ninox_id' => '90', 'client_name_or_business_name' => 'Ignorar basic']], 'DataSanitizedBasic');
        $run = $this->execute('import'); $this->assertSame('completed_with_observations', $run->status);
        $this->assertSame(1, $run->summary['source_MF']['pending']);
        $this->assertContains('adapter_pending', array_column($run->issues, 'code'));
        $this->assertDatabaseMissing('clients', ['name' => 'Ignorar basic']);
    }

    public function test_source_changes_do_not_overwrite_local_records(): void
    {
        $this->clients(); $this->execute('import');
        DB::table('clients')->update(['name' => 'Edición local']);
        $this->source('Clientes', [['ninox_table' => 'A', 'ninox_id' => '7', 'client_name_or_business_name' => 'Cambio externo']]);
        $run = $this->execute('import'); $this->assertSame(1, $run->summary['clients']['conflict']);
        $this->assertDatabaseHas('clients', ['name' => 'Edición local']);
    }

    public function test_one_import_resolves_histories_and_contract_associations_without_inventing_coverage(): void
    {
        $this->clients();
        $this->source('Equipos', [['ninox_table' => 'C', 'ninox_id' => '158', 'main_component' => 'Monitor',
            'equipment_img' => [], 'signature' => [], 'report_pdf' => [], 'tickets' => [],
            'customer_history' => [205], 'equipment_medical_centers_history' => [135]]]);
        $this->source('Centro_Asociado', [['ninox_table' => 'QC', 'ninox_id' => '135', 'equipment' => 158, 'centers' => 11, 'assigned_date' => '2024-01-01']]);
        $this->source('Clientes_Asociados', [['ninox_table' => 'RC', 'ninox_id' => '205', 'equipments' => 158, 'clients' => 7, 'assignation_datr' => '2024-01-01']]);
        $this->source('Contratos', [['ninox_table' => 'D', 'ninox_id' => '10', 'contract_code' => 'CTR-1', 'contract_name' => 'Contrato fuente', 'clients' => 7]]);
        $this->source('Equipos_Asociados_a_Contrato', [['ninox_table' => 'DB', 'ninox_id' => '50', 'contracts_id' => 10, 'equipment_id' => 158]]);
        $run = $this->execute('import');
        $this->assertSame(2, $run->context['relations']['equipment_linked']);
        $this->assertDatabaseCount('contract_equipment_sources', 1); $this->assertDatabaseCount('contract_equipment_coverages', 0);
        $this->assertDatabaseHas('maintenance_contracts', ['number' => 'CTR-1', 'active' => false]);
        $this->assertNotNull(DB::table('equipment')->value('client_id'));
        $this->assertNotNull(DB::table('equipment')->value('institution_id'));
    }

    public function test_duplicates_and_bad_json_are_reported_without_false_success(): void
    {
        $this->source('Clientes', [['ninox_table' => 'A', 'ninox_id' => '7'], ['ninox_table' => 'A', 'ninox_id' => '7']]);
        $run = $this->execute('import'); $this->assertContains('source_invalid', array_column($run->issues, 'code'));
        $this->assertDatabaseCount('clients', 0);
    }

    public function test_repeat_preserves_verified_catalog_images_when_source_file_is_later_missing(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aP9sAAAAASUVORK5CYII=');
        $file = 'files/logo/7/logo.png';
        $this->source('Marca', [['ninox_table' => 'N', 'ninox_id' => '7', 'brand_name' => 'Marca de fuente',
            'logo' => [['name' => 'logo.png', 'path' => $file, 'sha256' => hash('sha256', $png)]], 'equipment_id' => []]]);
        Storage::disk('source')->put('Marca/DataSanitized/'.$file, $png);
        $first = $this->execute('import'); $this->assertSame(1, $first->summary['brands']['created']);
        $path = DB::table('ninox_catalog_assets')->value('path'); $this->assertNotNull($path);
        Storage::disk('source')->delete('Marca/DataSanitized/'.$file);
        $second = $this->execute('import'); $this->assertSame(1, $second->summary['brands']['existing']);
        $this->assertDatabaseHas('ninox_catalog_assets', ['path' => $path, 'status' => 'ready']);
        $this->assertSame(1, $second->context['files']['available_catalog_images']);
        $this->assertSame(1, $second->context['files']['missing_input_files']);
    }

    public function test_generic_reader_imports_equipment_tickets_and_engineers_with_existing_adapters(): void
    {
        $this->clients();
        $this->source('Equipos', [['ninox_table' => 'C', 'ninox_id' => '158', 'main_component' => 'Monitor',
            'equipment_img' => [], 'signature' => [], 'report_pdf' => [], 'tickets' => []]]);
        $this->source('Tickets', [['ninox_table' => 'F', 'ninox_id' => '100', 'ticket_code' => 'TK-SOURCE',
            'ticket_date' => '2026-10-01', 'status' => 'Abierto', 'value_19' => []]]);
        $this->source('FSE_(Ingenieros_de_Campo)', [['ninox_table' => 'T', 'ninox_id' => '1', 'name' => 'Ingeniero fuente', 'photo' => []]]);
        $run = $this->execute('import');
        $this->assertSame(1, $run->summary['equipment']['created']);
        $this->assertSame(1, $run->summary['tickets']['created']); $this->assertSame(1, $run->summary['field_engineers']['created']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_erase_requires_explicit_confirmation_and_preserves_owner_role_and_institution(): void
    {
        $context = $this->workflow(); $other = User::factory()->create(); $other->assignRole('SuperAdmin');
        $this->assertCount(1, app(\App\Modules\Activities\Queries\ActivityQuery::class)->records('', ''));
        $this->assertThrows(fn () => app(StartOperation::class)->execute('erase'), ValidationException::class);
        $run = $this->execute('erase', 'BORRAR DATOS');
        $this->assertSame('completed', $run->status, json_encode($run->issues));
        $this->assertDatabaseCount('users', 1); $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
        $this->assertDatabaseCount('institutions', 1); $this->assertDatabaseCount('clients', 0);
        $this->assertDatabaseCount('equipment', 0); $this->assertDatabaseCount('services', 0);
        $this->assertCount(0, app(\App\Modules\Activities\Queries\ActivityQuery::class)->records('', ''));
        $this->assertTrue($this->admin->fresh()->hasRole('SuperAdmin'));
        $this->assertGreaterThan(0, app(OperationReport::class)->payload($run)['totals']['deleted']);
    }

    public function test_legacy_dataset_package_can_still_be_applied_explicitly(): void
    {
        $context = $this->workflow(); $before = DB::table('services')->get()->toJson();
        \App\Modules\Access\Models\GoogleAccount::create(['user_id' => $this->admin->id, 'subject' => 'owner-seed', 'email' => $this->admin->email]);
        Storage::disk('local')->put('documents/fixture.txt', 'archivo real de prueba');
        Queue::fake(); $run = app(StartOperation::class)->execute('seed');
        app(\App\Modules\DataManagement\Operations\CreateDatasetSeed::class)->execute($run);
        $run->update(['status' => 'completed', 'finished_at' => now()]); $run->refresh();
        $this->assertSame($before, DB::table('services')->get()->toJson());
        $path = Storage::disk('local')->path('data-management/operations/'.$run->id.'/seed.zip');
        $zip = new \ZipArchive; $this->assertTrue($zip->open($path));
        $extract = Storage::disk('local')->path('data-management/seed-test');
        app('files')->ensureDirectoryExists($extract); $zip->extractTo($extract);
        $encrypted = $zip->getFromName('database/seeders/data/dataset.enc');
        $this->assertNotFalse($zip->getFromName('database/seeders/GeneratedDatasetSeeder.php')); $zip->close();
        $this->assertStringNotContainsString($context['client']->name, $encrypted);
        $payload = json_decode(Crypt::decryptString($encrypted), true); $this->assertArrayHasKey('services', $payload['tables']);
        $this->execute('erase', 'BORRAR DATOS');
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $file = Storage::disk('local')->path('dataset.enc'); file_put_contents($file, $encrypted);
        app(ApplyDatasetSeed::class)->execute($file, $extract.'/database/seeders/data/files');
        $this->assertDatabaseHas('clients', ['id' => $context['client']->id, 'name' => $context['client']->name]);
        $this->assertDatabaseHas('services', ['ticket_id' => $context['ticket']->id]);
        $this->assertDatabaseHas('google_accounts', ['subject' => 'owner-seed']);
        $this->assertSame('archivo real de prueba', Storage::disk('local')->get('documents/fixture.txt'));
        $this->assertDatabaseHas('data_operations', ['operation' => 'seed_apply', 'status' => 'completed']);
        $this->assertThrows(fn () => app(ApplyDatasetSeed::class)->execute($file, $extract.'/database/seeders/data/files'), \RuntimeException::class);
    }

    public function test_operation_is_denied_to_regular_admin_and_seed_download_is_private(): void
    {
        $this->workflow(); $run = $this->execute('seed');
        $user = User::factory()->create(['can_access_admin' => true]); $user->assignRole('Administrador'); $this->actingAs($user);
        Livewire::test(DataManagementPage::class)->call('startOperation', 'erase')->assertStatus(422);
        Livewire::test(DataManagementPage::class)->call('requestErase')->assertForbidden();
        Livewire::test(DataManagementPage::class)->call('downloadSeed', $run->id)->assertForbidden();
    }

    public function test_revoked_superadmin_and_competing_operations_are_rejected(): void
    {
        $this->clients(); Queue::fake(); $run = app(StartOperation::class)->execute('import');
        $this->assertThrows(fn () => app(StartOperation::class)->execute('seed'), ValidationException::class);
        $this->admin->update(['is_active' => false]); app()->call([new RunDataOperation($run->id), 'handle']);
        $this->assertSame('failed', $run->fresh()->status); $this->assertDatabaseCount('clients', 0);
        $summary = app(OperationReport::class)->payload($run->fresh()); $this->assertFalse($summary['database_modified']);
    }

    public function test_missing_source_creates_a_failed_execution_when_it_disappears_after_queueing(): void
    {
        $this->clients(); Queue::fake(); $run = app(StartOperation::class)->execute('import');
        config(['data-management.source_root' => Storage::disk('source')->path('gone')]);
        app()->call([new RunDataOperation($run->id), 'handle']);
        $this->assertSame('failed', $run->fresh()->status);
        Storage::disk('local')->assertExists('data-management/operations/'.$run->id.'/errors.json');
    }
}
