<?php

namespace Tests\Feature;

use App\Modules\Contracts\Actions\{SaveContract, SaveCoverage};
use App\Modules\Contracts\Models\{MaintenanceContract, ContractEquipmentSource};
use App\Modules\Contracts\UI\Coverages;
use App\Modules\DataManagement\Actions\StartContractImport;
use App\Modules\DataManagement\Import\{ContractRecord, ContractEquipmentRecord};
use App\Modules\DataManagement\Jobs\ImportContractPackage;
use App\Modules\DataManagement\Models\DataSourceRecord;
use App\Modules\DataManagement\Queries\OperationalReadiness;
use App\Modules\DataManagement\Support\{ContractPackage, MappingStore};
use App\Modules\DataManagement\UI\DataManagementPage;
use App\Modules\Equipment\Models\ReceivedEquipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Queue, Storage};
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\WorkflowFixture;
use Tests\TestCase;

class ContractDataImportTest extends TestCase
{
    use RefreshDatabase, WorkflowFixture;

    private array $context;

    protected function setUp(): void
    {
        parent::setUp(); $this->bootWorkflow(); Storage::fake('local');
        $path = Storage::disk('local')->path('mapping.json');
        copy(base_path('data/correspondencias.json.example'), $path);
        config(['data-management.mapping_path' => $path, 'data-management.inventory_root' => Storage::disk('local')->path('empty')]);
        $this->context = $this->workflow();
        DataSourceRecord::create(['entity' => 'clients', 'source_table' => 'A', 'source_id' => '700',
            'record_id' => $this->context['client']->id, 'source_hash' => str_repeat('a', 64), 'payload' => []]);
        ReceivedEquipment::create(['source_table' => 'C', 'source_id' => '158', 'equipment_id' => $this->context['equipment']->id,
            'source_hash' => str_repeat('b', 64), 'payload' => []]);
    }

    private function contract(array $changes = []): array
    {
        return $changes + ['ninox_table' => 'D', 'ninox_id' => '10', 'contract_code' => 'CTR-001',
            'contract_name' => 'Contrato de fuente', 'clients' => 700, 'duration' => 2, 'duration_days' => 730,
            'responsibility_signature' => 'Valor privado'];
    }

    private function association(array $changes = []): array
    {
        return $changes + ['ninox_table' => 'DB', 'ninox_id' => '50', 'contracts_id' => 10, 'equipment_id' => 158];
    }

    private function package(?array $contracts = null, ?array $equipment = null): string
    {
        $id = str_replace('-', '', (string) \Illuminate\Support\Str::uuid());
        $directory = 'data-management/contract-inbox/'.$id;
        $manifest = ['version' => 1, 'id' => $id, 'created_at' => now()->utc()->format('Y-m-d\TH:i:s.u\Z'), 'tables' => []];
        foreach (['maintenance_contracts' => $contracts ?? [$this->contract()], 'contract_equipment_sources' => $equipment ?? [$this->association()]] as $entity => $records) {
            $isContract = $entity === 'maintenance_contracts';
            $json = implode("\n", array_map(fn ($row) => json_encode($row), $records))."\n";
            Storage::disk('local')->put($directory.'/'.$entity.'.jsonl', $json);
            $manifest['tables'][$entity] = ['source_table' => $isContract ? 'D' : 'DB',
                'source_name' => $isContract ? 'Contratos' : 'Equipos_Asociados_a_Contrato',
                'records' => count($records), 'sha256' => hash('sha256', $json)];
        }
        Storage::disk('local')->put($directory.'/package.json', json_encode($manifest));
        return $directory;
    }

    private function runImport()
    {
        Queue::fake(); $run = app(StartContractImport::class)->execute();
        app()->call([new ImportContractPackage($run->id), 'handle']);
        return $run->fresh();
    }

    public function test_queue_imports_original_contracts_inactive_and_stages_equipment_without_dates_or_visits(): void
    {
        $this->package(); Queue::fake(); $run = app(StartContractImport::class)->execute();
        Queue::assertPushed(ImportContractPackage::class, fn ($job) => $job->connection === 'database' && $job->queue === 'data-imports');
        $this->assertDatabaseCount('maintenance_contracts', 0);
        app()->call([new ImportContractPackage($run->id), 'handle']);
        $contract = MaintenanceContract::firstOrFail();
        $this->assertFalse($contract->active); $this->assertSame('CTR-001', $contract->number);
        $this->assertSame($this->context['client']->id, $contract->client_id);
        $this->assertDatabaseHas('contract_equipment_sources', ['maintenance_contract_id' => $contract->id,
            'equipment_id' => $this->context['equipment']->id, 'source_id' => '50']);
        $this->assertDatabaseCount('contract_equipment_coverages', 0); $this->assertDatabaseCount('maintenance_visits', 0);
        $source = DataSourceRecord::where('entity', 'maintenance_contracts')->firstOrFail();
        $this->assertSame(730, $source->payload['duration_days']);
        $this->assertStringNotContainsString('Valor privado', $source->getRawOriginal('payload'));
        $ack = json_decode(Storage::disk('local')->get('data-management/imports/'.$run->id.'/ack.json'), true);
        $this->assertSame('load_contracts_and_equipment', $ack['operation']);
        $this->assertTrue($ack['requires_relationship_validation']);
    }

    public function test_replay_preserves_local_edits_and_changed_source_is_a_conflict(): void
    {
        $this->package(); $this->runImport();
        $contract = MaintenanceContract::first(); $contract->update(['name' => 'Edición local', 'active' => true]);
        $run = $this->runImport(); $this->assertSame(1, $run->summary['maintenance_contracts']['existing']);
        $this->assertSame('Edición local', $contract->fresh()->name); $this->assertTrue($contract->fresh()->active);
        $this->package([$this->contract(['contract_name' => 'Cambio externo'])]); $run = $this->runImport();
        $this->assertSame(1, $run->summary['maintenance_contracts']['conflict']);
        $this->assertDatabaseCount('maintenance_contracts', 1); $this->assertDatabaseCount('contract_equipment_sources', 1);
        $this->assertSame('Edición local', $contract->fresh()->name);
        $this->assertNull(ContractEquipmentSource::first()->maintenance_contract_id);
    }

    public function test_incomplete_identity_is_loaded_inactive_and_occupied_numbers_remain_conflicts(): void
    {
        $importer = app(ContractRecord::class);
        $result = $importer->execute($this->contract(['contract_code' => '']), $this->admin->id);
        $this->assertSame('created', $result['status']);
        $this->assertContains('source_identity_incomplete', array_column(array_filter($result['issues'], 'is_array'), 'code'));
        $this->assertFalse(MaintenanceContract::first()->active);
        $this->assertSame('conflict', $importer->execute($this->contract(['contract_name' => null]), $this->admin->id)['status']);
        $importer->execute($this->contract(['ninox_id' => '11']), $this->admin->id);
        $this->assertSame('conflict', $importer->execute($this->contract(['ninox_id' => '12']), $this->admin->id)['status']);
        $this->assertDatabaseCount('maintenance_contracts', 2);
    }

    public function test_legacy_package_keeps_structured_identity_warnings_without_aborting(): void
    {
        $this->package([$this->contract(['contract_code' => '', 'contract_name' => null])]);
        $run = $this->runImport();
        $this->assertSame('completed_with_observations', $run->status);
        $this->assertSame(1, $run->summary['maintenance_contracts']['created']);
        $this->assertContains('source_identity_incomplete', array_column($run->issues, 'code'));
        $this->assertFalse(MaintenanceContract::first()->active);
    }

    public function test_ambiguous_clients_and_missing_equipment_stay_pending_with_encrypted_source(): void
    {
        $this->package([$this->contract(['clients' => [700, 701]])], [$this->association(['equipment_id' => 999])]);
        $run = $this->runImport(); $this->assertNull(MaintenanceContract::first()->client_id);
        $this->assertNull(ContractEquipmentSource::first()->equipment_id);
        $this->assertContains('contract_client_pending', array_column($run->issues, 'code'));
        $this->assertContains('equipment_reference_pending', array_column($run->issues, 'code'));
        $source = ContractEquipmentSource::first(); $this->assertSame(999, $source->payload['equipment_id']);
        $this->assertArrayNotHasKey('payload', $source->toArray());
    }

    public function test_missing_equipment_reference_resolves_on_repeat_without_duplicate_association(): void
    {
        $this->package(null, [$this->association(['equipment_id' => 999])]); $this->runImport();
        ReceivedEquipment::first()->update(['source_id' => '999']); $run = $this->runImport();
        $this->assertSame(1, $run->summary['contract_equipment_sources']['updated']);
        $this->assertSame($this->context['equipment']->id, ContractEquipmentSource::first()->equipment_id);
        $this->assertDatabaseCount('contract_equipment_sources', 1);
    }

    public function test_coverage_requires_activation_and_individually_confirmed_months(): void
    {
        $this->package(); $this->runImport(); $contract = MaintenanceContract::first(); $source = ContractEquipmentSource::first();
        Livewire::test(Coverages::class, ['contractId' => $contract->id])->assertSee('Equipos asociados en los datos importados')
            ->call('prepareImportedCoverage', $source->id)->assertStatus(422);
        $contract = app(SaveContract::class)->execute([...$contract->getAttributes(), 'active' => true], $contract->id);
        Livewire::test(Coverages::class, ['contractId' => $contract->id])->call('prepareImportedCoverage', $source->id)
            ->assertSet('equipment_id', (string) $this->context['equipment']->id)->assertSet('first_month', '')
            ->call('save')->assertHasErrors(['first_month', 'end_month'])
            ->set('first_month', '2027-01')->set('end_month', '2029-12')->call('save')->assertHasNoErrors()->assertSee('Cobertura definida');
        $this->assertDatabaseHas('contract_equipment_coverages', ['first_month' => '2027-01', 'end_month' => '2029-12']);
        $this->assertDatabaseCount('maintenance_plans', 0); $this->assertDatabaseCount('maintenance_visits', 0);
    }

    public function test_association_from_another_contract_cannot_be_selected(): void
    {
        $this->package(); $this->runImport(); $source = ContractEquipmentSource::first();
        $other = app(SaveContract::class)->execute(['number' => 'OTHER', 'name' => 'Otro contrato', 'active' => true, 'lock_version' => 0]);
        Livewire::test(Coverages::class, ['contractId' => $other->id])->call('prepareImportedCoverage', $source->id)->assertNotFound();
    }

    public function test_existing_client_mismatch_blocks_confirmation_and_never_changes_equipment_owner(): void
    {
        $this->package(); $this->runImport(); $contract = MaintenanceContract::first();
        $other = $this->saveWorkflow('clients', ['name' => 'Otro cliente', 'active' => true]);
        $contract->update(['active' => true, 'client_id' => $other->id]); $run = $this->runImport();
        $this->assertContains('contract_equipment_client_conflict', array_column($run->issues, 'code'));
        $this->assertSame($this->context['client']->id, $this->context['equipment']->fresh()->client_id);
        $this->expectException(ValidationException::class);
        app(SaveCoverage::class)->execute($contract->id, ['equipment_id' => $this->context['equipment']->id,
            'first_month' => '2027-01', 'end_month' => '2027-12', 'lock_version' => 0]);
    }

    public function test_hash_duplicates_and_wrong_mapping_are_rejected_before_queueing(): void
    {
        $directory = $this->package([$this->contract(), $this->contract()]); $reader = app(ContractPackage::class);
        $this->assertThrows(fn () => $reader->rows($reader->read($directory)), ValidationException::class);
        $directory = $this->package(); Storage::disk('local')->put($directory.'/maintenance_contracts.jsonl', 'changed');
        $this->assertThrows(fn () => $reader->read($directory), ValidationException::class);
        $this->package(); $store = app(MappingStore::class); $data = $store->read();
        $data['Equipos_Asociados_a_Contrato'] = 'contract_equipment_coverages'; file_put_contents($store->path(), json_encode($data));
        $this->assertThrows(fn () => app(StartContractImport::class)->execute(), ValidationException::class);
        $this->assertDatabaseCount('maintenance_contracts', 0);
    }

    public function test_worker_rechecks_authorization_and_refuses_revoked_access(): void
    {
        $this->package(); Queue::fake(); $run = app(StartContractImport::class)->execute();
        $this->admin->update(['is_active' => false]);
        app()->call([new ImportContractPackage($run->id), 'handle']);
        $this->assertSame('failed', $run->fresh()->status); $this->assertDatabaseCount('maintenance_contracts', 0);
    }

    public function test_admin_shows_actual_pending_counts_and_import_download(): void
    {
        $this->package(); $run = $this->runImport();
        $rows = collect(app(OperationalReadiness::class)->execute([]))->keyBy('label');
        $this->assertSame(1, $rows['Asociaciones que requieren cobertura']['count']);
        $this->assertSame(0, $rows['Equipos sin cliente']['count']);
        $this->assertStringContainsString('No se detectó', $rows['Fuente maestra de contactos']['next']);
        Livewire::test(DataManagementPage::class)->assertSee('Pendientes en la base de datos')
            ->call('selectTab', 'imports')->assertSee('Cargar contratos y equipos')->call('downloadImport', $run->id)->assertFileDownloaded();
    }
}
