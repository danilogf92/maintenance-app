<?php

namespace App\Modules\DataManagement\Operations;

use App\Modules\DataManagement\Import\{CatalogRecord, ContractRecord, ContractEquipmentRecord, EquipmentHistoryRecord};
use Illuminate\Support\Facades\DB;

class ImportRows
{
    public function execute(string $code, array $group, array $groups, int $actor): array
    {
        $rows = $group['rows']; $directory = $group['batch_directory'] ?? $group['directory']; $entity = $group['entity'];
        $reader = match ($code) {
            'C' => \App\Modules\Equipment\Import\EquipmentSource::class,
            'F' => \App\Modules\Tickets\Import\TicketSource::class,
            'T' => \App\Modules\FieldEngineers\Import\EngineerSource::class,
            'K' => \App\Modules\Services\Import\SourceRecords::class, default => null,
        };
        if ($reader) { $rows = app($reader)->read($directory.'/records.jsonl'); }
        if (in_array($code, ['N', 'O'], true)) { $rows = app(\App\Modules\Catalogs\Import\CatalogSource::class)->read($directory, $entity); }
        $counts = ['read' => count($rows), 'created' => 0, 'updated' => 0, 'existing' => 0, 'conflict' => 0, 'rejected' => 0, 'pending' => 0]; $issues = []; $metadataCreated = 0;
        $activityParents = $code === 'LB' ? app(\App\Modules\DataManagement\ServiceDetails\ActivityParents::class)->forRows($rows) : [];
        foreach ($rows as $row) {
            if ($code === 'LB' && isset($group['target_report_id'])) {
                $parent = \App\Modules\DataManagement\Support\HistoryValue::single($row['report_id'] ?? $row['value_5'] ?? null)
                    ?? $activityParents[$row['ninox_id']] ?? null;
                if ($parent !== $group['target_report_id']) {
                    $counts['pending']++;
                    $issues[] = ['severity' => 'warning', 'code' => 'activity_parent_conflict', 'entity' => $entity,
                        'source_id' => (string) $row['ninox_id'],
                        'message' => 'La actividad tiene un informe distinto o su referencia es ambigua.'];
                    continue;
                }
            }
            try { $result = DB::transaction(fn () => $this->one($code, $row, $group, $groups, $actor, $activityParents[$row['ninox_id']] ?? null)); }
            catch (\Throwable $exception) {
                $counts['rejected']++;
                $issues[] = ['severity' => 'error', 'code' => 'record_rejected', 'entity' => $entity,
                    'source_id' => (string) $row['ninox_id'],
                    'field' => $exception instanceof \Illuminate\Validation\ValidationException ? array_key_first($exception->errors()) : null,
                    'message' => 'Registro rechazado. Revisa los campos y referencias; la escritura de este registro se revirtió.'];
                continue;
            }
            if (is_string($result)) { $result = ['status' => $result]; }
            $metadataCreated += (int) ($result['metadata_created'] ?? false);
            if (isset($result['status'])) { $counts[$result['status'] === 'conflicts' ? 'conflict' : $result['status']]++; }
            else { foreach (['created', 'updated', 'existing', 'conflicts'] as $key) { $counts[$key === 'conflicts' ? 'conflict' : $key] += $result[$key] ?? 0; } }
            $result['issues'] = [...($result['issues'] ?? []), ...app(\App\Modules\DataManagement\Batch\ReferencePresence::class)->issues($row, $group['source_directory'] ?? $group['directory'])];
            if (($result['invalid'] ?? 0) || ($result['images_invalid'] ?? 0)) {
                $result['issues'][] = ['severity' => 'warning', 'code' => 'file_missing_or_invalid', 'message' => 'Hay adjuntos ausentes o inválidos en esta bitácora.'];
            }
            foreach ($result['issues'] ?? [] as $issue) {
                $issues[] = is_array($issue) ? $issue + ['entity' => $entity, 'source_id' => (string) $row['ninox_id']]
                    : ['severity' => 'warning', 'code' => $issue, 'entity' => $entity, 'source_id' => (string) $row['ninox_id'],
                        'message' => in_array($code, ['D', 'DB'], true) ? \App\Modules\DataManagement\Configuration\ContractIssues::message($issue)
                            : \App\Modules\DataManagement\Configuration\HistoryIssues::message($issue)];
            }
            if (($result['conflicts'] ?? 0) || in_array($result['status'] ?? '', ['conflict', 'conflicts'], true)) {
                $issues[] = ['severity' => 'error', 'code' => 'source_conflict', 'entity' => $entity,
                    'source_id' => (string) $row['ninox_id'], 'message' => 'Origen cambiado o identidad ocupada. Se conservó el registro local.'];
            }
        }
        return compact('counts', 'issues', 'metadataCreated');
    }

    private function one(string $code, array $row, array $group, array $groups, int $actor, ?string $activityParent): array|string
    {
        return match ($code) {
            'LB', 'OE', 'WB', 'SC', 'AD' => app(\App\Modules\DataManagement\ServiceDetails\ImportServiceDetail::class)->execute($code, $row, $group['source_directory'] ?? $group['directory'], $actor, $activityParent),
            'A', 'B' => app(CatalogRecord::class)->execute($group['entity'], $row),
            'D' => app(ContractRecord::class)->execute($row, $actor),
            'DB' => app(ContractEquipmentRecord::class)->execute($row),
            'QC', 'RC' => app(EquipmentHistoryRecord::class)->execute($group['entity'], $row),
            'C' => app(\App\Modules\Equipment\Import\ImportEquipment::class)->execute($row),
            'Q' => app(\App\Modules\Equipment\Import\ImportEquipmentComponent::class)->execute($row, $group['source_directory'] ?? $group['directory']),
            'F' => app(\App\Modules\Tickets\Import\ImportTicket::class)->execute($row),
            'T' => app(\App\Modules\FieldEngineers\Import\ImportEngineer::class)->execute($row),
            'N', 'O' => app(\App\Modules\Catalogs\Import\ImportCatalogRecord::class)->execute($group['entity'], $row,
                $code === 'O' ? app(\App\Modules\Catalogs\Import\BrandEvidence::class)->candidates(array_values($groups['N']['rows'] ?? []), $row) : null, $group['source_directory'] ?? $group['directory']),
            'K' => app(\App\Modules\Services\Import\ImportServiceLogs::class)->execute([$row], ['tickets' => [], 'technicians' => []], [$group['source_directory'] ?? $group['directory']]),
            default => throw new \LogicException('Adaptador no disponible.'),
        };
    }
}
