<?php

namespace App\Modules\DataManagement\Import;

use App\Modules\Contracts\Models\{ContractEquipmentSource, MaintenanceContract};
use App\Modules\DataManagement\Models\DataSourceRecord;
use App\Modules\DataManagement\Support\HistoryValue;
use App\Modules\Equipment\Models\ReceivedEquipment;
use Illuminate\Support\Facades\DB;

class ContractEquipmentRecord
{
    public function execute(array $source, array $conflictingContracts = []): array
    {
        $hash = hash('sha256', json_encode($source, JSON_THROW_ON_ERROR));
        $existing = ContractEquipmentSource::where('source_id', (string) $source['ninox_id'])->lockForUpdate()->first();
        if ($existing && $existing->source_hash !== $hash) {
            return ['status' => 'conflict', 'issues' => ['source_conflict']];
        }
        $contractSource = HistoryValue::single($source['contracts_id'] ?? null);
        $equipmentSource = HistoryValue::single($source['equipment_id'] ?? null);
        $contractReference = $contractSource ? DataSourceRecord::where('entity', 'maintenance_contracts')
            ->where('source_table', 'D')->where('source_id', $contractSource)->first() : null;
        $contract = $contractReference ? MaintenanceContract::find($contractReference->record_id) : null;
        $received = $equipmentSource ? ReceivedEquipment::where('source_table', 'C')->where('source_id', $equipmentSource)->first() : null;
        $equipment = $received ? DB::table('equipment')->find($received->equipment_id) : null;
        $issues = [];
        if (in_array($contractSource, $conflictingContracts, true)) { $contract = null; $issues[] = 'contract_source_conflict'; }
        if (! $contract) { $issues[] = 'contract_reference_pending'; }
        if (! $equipment) { $issues[] = 'equipment_reference_pending'; }
        if ($contract?->client_id && $equipment?->client_id && $contract->client_id !== $equipment->client_id) {
            $issues[] = 'contract_equipment_client_conflict';
        }
        $hasCoverage = $contract && $equipment && $contract->coverages()->where('equipment_id', $equipment->id)->exists();
        if (! $hasCoverage) { $issues[] = 'coverage_months_required'; }
        $record = $existing ?? new ContractEquipmentSource;
        $record->fill(['source_id' => (string) $source['ninox_id'], 'source_hash' => $hash,
            'maintenance_contract_id' => $contract?->id, 'equipment_id' => $equipment?->id, 'issues' => $issues]);
        if (! $existing) { $record->payload = $source; }
        $status = ! $existing ? 'created' : ($record->isDirty() ? 'updated' : 'existing');
        if ($record->isDirty()) { $record->save(); }

        return ['status' => $status, 'issues' => $issues];
    }
}
