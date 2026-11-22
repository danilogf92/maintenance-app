<?php

namespace App\Modules\DataManagement\Import;

use App\Modules\Contracts\Models\MaintenanceContract;
use App\Modules\DataManagement\Models\DataSourceRecord;
use App\Modules\DataManagement\Support\HistoryValue;
use Illuminate\Support\Facades\DB;

class ContractRecord
{
    public function execute(array $source, int $actorId): array
    {
        $identity = ['entity' => 'maintenance_contracts', 'source_table' => 'D', 'source_id' => (string) $source['ninox_id']];
        $hash = hash('sha256', json_encode($source, JSON_THROW_ON_ERROR));
        $review = app(ImportIdentity::class)->contract($source);
        $existing = DataSourceRecord::where($identity)->lockForUpdate()->first();
        if ($existing) {
            $record = MaintenanceContract::find($existing->record_id);
            if ($existing->source_hash !== $hash || ! $record) {
                return ['status' => 'conflict', 'issues' => ['source_conflict']];
            }
            // Replays preserve every local edit, including activation and client corrections.
            return ['status' => 'existing', 'issues' => [
                ...app(ImportIdentity::class)->unresolved($review, $record, ['contract_code' => 'number', 'contract_name' => 'name']),
                ...($record->client_id ? [] : ['contract_client_pending']),
            ]];
        }

        $number = $review['number']; $name = $review['name'];
        $code = 'CT-SRC-D-'.$source['ninox_id'];
        if (MaintenanceContract::where('number', trim($number))->orWhere('code', $code)->exists()) {
            return ['status' => 'conflict', 'issues' => ['contract_number_conflict']];
        }
        $clientSource = HistoryValue::single($source['clients'] ?? null);
        $client = $clientSource ? DataSourceRecord::where('entity', 'clients')->where('source_table', 'A')
            ->where('source_id', $clientSource)->first() : null;
        $clientId = $client && DB::table('clients')->where('id', $client->record_id)->exists() ? $client->record_id : null;
        // Source durations have no confirmed unit or per-equipment validity. Never infer coverage.
        $record = MaintenanceContract::create(['code' => $code, 'number' => trim($number), 'name' => trim($name),
            'client_id' => $clientId, 'active' => false,
            'notes' => $review['issues'] ? 'Importado desde Ninox D-'.$source['ninox_id'].'. Identidad pendiente de completar; revisar número y nombre antes de activar. Los valores originales se conservan en la trazabilidad.' : null, 'created_by' => $actorId, 'lock_version' => 1]);
        DataSourceRecord::create($identity + ['record_id' => $record->id, 'source_hash' => $hash, 'payload' => $source]);

        return ['status' => 'created', 'issues' => [...$review['issues'], 'contract_review_required', ...($clientId ? [] : ['contract_client_pending'])]];
    }
}
