<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Contracts\Models\MaintenanceContract;
use App\Modules\DataManagement\Import\{CatalogRecord, ContractRecord};
use App\Modules\DataManagement\Jobs\RunDataOperation;
use App\Modules\DataManagement\Models\{DataOperation, DataSourceRecord};
use App\Modules\Services\Models\NinoxServiceImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Queue, Storage};
use Tests\Support\{WorkflowFixture, ImportBatchFixture};
use Tests\TestCase;

class ImportPendingDataTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture, ImportBatchFixture;

    protected function setUp(): void { parent::setUp(); $this->bootBatchImport(); }

    public function test_command_loads_all_five_sources_with_incomplete_identity_and_preserves_replays(): void
    {
        $fixture = $this->workflow();
        NinoxServiceImport::create(['service_id' => $fixture['service']->id, 'ninox_table' => 'K', 'ninox_id' => '10',
            'source_hash' => hash('sha256', 'parent'), 'payload' => ['ninox_table' => 'K', 'ninox_id' => '10']]);
        $this->putSource('B', array_map(fn ($id) => ['ninox_table' => 'B', 'ninox_id' => (string) $id, 'name' => null], [293, 302, 306, 313, 317]));
        $this->putSource('D', array_map(fn ($id) => ['ninox_table' => 'D', 'ninox_id' => (string) $id,
            'contract_code' => '', 'contract_name' => null], [50, 57, 58, 59, 60, 61]));
        $this->putSource('LB', [['ninox_table' => 'LB', 'ninox_id' => '1', 'report_id' => 10, 'description' => 'Actividad real']]);
        $this->putSource('OE', [['ninox_table' => 'OE', 'ninox_id' => '2', 'service_report' => 10, 'description' => 'Componente real']]);
        $this->putSource('WB', [['ninox_table' => 'WB', 'ninox_id' => '3', 'value_2' => [10], 'value_1' => 'Recomendación real']]);
        $before = DB::table('institutions')->count();
        $this->artisan('data:import-pending')->assertSuccessful();
        Queue::assertPushed(RunDataOperation::class, 1);
        $run = DataOperation::latest()->firstOrFail();
        app()->call([new RunDataOperation($run->id), 'handle']);
        $done = $this->drainImport($run);
        foreach (['institutions' => 5, 'maintenance_contracts' => 6, 'activities' => 1,
            'service_components' => 1, 'service_recommendations' => 1] as $entity => $count) {
            $this->assertSame($count, $done->summary[$entity]['created']);
            $this->assertSame(0, $done->summary[$entity]['rejected']);
        }
        $this->assertSame($before + 5, DB::table('institutions')->count());
        $this->assertSame(0, MaintenanceContract::where('active', true)->count());
        $again = $this->drainImport($this->beginImport());
        $this->assertSame(5, $again->summary['institutions']['existing']);
        $this->assertSame(6, $again->summary['maintenance_contracts']['existing']);
        $this->assertContains('source_identity_incomplete', array_column($again->issues, 'code'));
        $this->assertSame(1, $again->summary['service_components']['existing']);
    }

    public function test_long_and_missing_institution_names_are_preserved_encrypted_and_local_corrections_survive(): void
    {
        $importer = app(CatalogRecord::class);
        foreach (['293' => null, '302' => str_repeat('á', 300)] as $id => $name) {
            $source = ['ninox_table' => 'B', 'ninox_id' => $id, 'name' => $name];
            $result = $importer->execute('institutions', $source);
            $this->assertSame('created', $result['status']);
            $trace = DataSourceRecord::where('source_table', 'B')->where('source_id', $id)->firstOrFail();
            $this->assertSame($name, $trace->payload['name']);
            $this->assertNotSame(json_encode($source), $trace->getRawOriginal('payload'));
            $this->assertStringContainsString('Nombre pendiente', DB::table('institutions')->where('id', $trace->record_id)->value('name'));
            DB::table('institutions')->where('id', $trace->record_id)->update(['name' => 'Nombre revisado']);
            $repeat = $importer->execute('institutions', $source);
            $this->assertSame('existing', $repeat['status']);
            $this->assertNotContains('source_identity_incomplete', array_column($repeat['issues'], 'code'));
            $this->assertSame('Nombre revisado', DB::table('institutions')->where('id', $trace->record_id)->value('name'));
        }
    }

    public function test_contract_keeps_valid_identity_fields_and_never_infers_coverage(): void
    {
        $source = ['ninox_table' => 'D', 'ninox_id' => '50', 'contract_code' => 'REAL-50', 'contract_name' => null, 'duration_days' => 730];
        $result = app(ContractRecord::class)->execute($source, $this->admin->id);
        $this->assertSame('created', $result['status']);
        $record = MaintenanceContract::firstOrFail();
        $this->assertSame('REAL-50', $record->number); $this->assertFalse($record->active);
        $this->assertStringContainsString('Identidad pendiente', $record->notes);
        $record->update(['name' => 'Nombre revisado', 'active' => true]);
        app(ContractRecord::class)->execute($source, $this->admin->id);
        $this->assertSame('Nombre revisado', $record->fresh()->name); $this->assertTrue($record->fresh()->active);
        $this->assertDatabaseCount('contract_equipment_coverages', 0);
        $this->assertSame(730, DataSourceRecord::where('entity', 'maintenance_contracts')->first()->payload['duration_days']);
    }

    public function test_changed_source_and_existing_business_numbers_are_not_silently_overwritten(): void
    {
        $source = ['ninox_table' => 'D', 'ninox_id' => '50', 'contract_code' => 'REAL-50', 'contract_name' => null];
        $importer = app(ContractRecord::class); $importer->execute($source, $this->admin->id);
        $this->assertSame('conflict', $importer->execute([...$source, 'contract_name' => 'Cambio externo'], $this->admin->id)['status']);
        $this->assertSame('conflict', $importer->execute([...$source, 'ninox_id' => '51'], $this->admin->id)['status']);
        $this->assertDatabaseCount('maintenance_contracts', 1);
    }

    public function test_command_refuses_non_admin_and_busy_import_without_enqueuing_twice(): void
    {
        $user = User::factory()->create();
        $this->artisan('data:import-pending', ['--actor' => $user->email])->assertFailed();
        $this->assertDatabaseCount('data_operations', 0);
        $this->artisan('data:import-pending')->assertSuccessful();
        $this->artisan('data:import-pending')->assertFailed();
        $this->assertDatabaseCount('data_operations', 1);
        Queue::assertPushed(RunDataOperation::class, 1);
    }
}
