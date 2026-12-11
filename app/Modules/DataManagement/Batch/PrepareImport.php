<?php

namespace App\Modules\DataManagement\Batch;

use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\Operations\{SourceSnapshot, SourceConnection};
use App\Modules\DataManagement\Jobs\ProcessImportBatch;
use Illuminate\Support\Facades\{DB, Storage};

class PrepareImport
{
    public const ORDER = ['A','B','N','O','C','F','K','T','QC','RC','D','DB','GBHB','LB','OE','WB','Q','SC','AD'];

    public function execute(DataOperation $run): void
    {
        $queueConnection = config('queue.connections.database.connection') ?: DB::getDefaultConnection();
        if ($queueConnection !== DB::getDefaultConnection()) { throw new \RuntimeException('La cola de importación debe usar la misma conexión de base de datos que el proyecto.'); }
        $run->update(['step' => 'Preparando registros del origen sin copiar adjuntos']);
        $activitiesOnly = $run->context['activities_only'] ?? false;
        $allowedCodes = $activitiesOnly ? ['K', 'LB', 'OE', 'WB', 'SC', 'AD'] : (($run->context['equipment_only'] ?? false) ? ['A', 'B', 'C', 'QC', 'RC', 'Q'] : null);
        $activityServiceId = $run->context['activity_service_id'] ?? null;
        $activityIds = null;
        if ($activityServiceId) {
            $allowedCodes = ['LB'];
            $import = \App\Modules\Workflow\Queries\VisibleRecords::query('services')
                ->findOrFail($activityServiceId)->ninoxImport()->where('ninox_table', 'K')->firstOrFail();
            $activityIds = \App\Modules\DataManagement\Support\HistoryValue::references($import->payload['activities_findings'] ?? null) ?? [];
        }
        $snapshot = app(SourceSnapshot::class)->create($run, false, $allowedCodes, $activityIds);
        if ($activityServiceId && !isset($snapshot['groups']['LB'])) {
            throw new \App\Modules\DataManagement\Operations\OperationException(
                'report_activities_missing', 'La exportación LB conectada no contiene las actividades referenciadas por este informe.', 'activities'
            );
        }
        if ($activityServiceId) {
            $snapshot['groups']['LB']['target_report_id'] = (string) $import->ninox_id;
            $exportedIds = array_map(fn ($row) => (string) $row['ninox_id'], $snapshot['groups']['LB']['rows']);
            $missingIds = array_diff($activityIds, $exportedIds);
            if ($missingIds) {
                $snapshot['issues'][] = ['severity' => 'warning', 'entity' => 'activities', 'code' => 'activity_ids_not_exported',
                    'message' => 'Referencias ausentes en la exportación LB: '.implode(', ', array_slice($missingIds, 0, 30))];
            }
        }
        if ($activitiesOnly && !$snapshot['groups']) {
            throw new \App\Modules\DataManagement\Operations\OperationException(
                'report_details_source_missing', 'La carpeta conectada no contiene registros válidos de informes, actividades, componentes, recomendaciones, firmas o repuestos.', 'services'
            );
        }
        $summary = []; $total = 0; $pending = 0;
        $issues = $snapshot['issues']; $labels = [];
        foreach ($snapshot['groups'] as $code => &$group) {
            $group['count'] = count($group['rows']); $total += $group['count']; unset($group['rows']);
            $entity = $group['entity'] ?? 'source_'.$code; $labels[$entity] = $group['name'];
            if (!$group['entity']) {
                $summary[$entity] = ['read' => $group['count'], 'pending' => $group['count']]; $pending += $group['count'];
                $issues[] = ['severity' => 'warning', 'entity' => $group['name'], 'code' => 'adapter_pending',
                    'message' => 'Fuente detectada sin adaptador operativo.'];
            }
        }
        unset($group);
        $groups = $snapshot['groups'];
        $context = $run->context;
        $context['source'] = app(SourceConnection::class)->label(); $context['entity_labels'] = $labels;
        $context['batch'] = ['sequence' => 0, 'phase' => 0, 'offset' => 0, 'processed' => $pending, 'total' => $total,
            'completed_batches' => 0, 'snapshot_ready' => true];
        $context['import_conflicts'] = [];
        Storage::disk('local')->put('data-management/operations/'.$run->id.'/input/manifest.json',
            json_encode(['format' => 1, 'groups' => $groups], JSON_THROW_ON_ERROR));
        DB::transaction(function () use ($run, $context, $summary, $issues) {
            $run->update(compact('context', 'summary', 'issues'));
            ProcessImportBatch::dispatch($run->id, 0)->beforeCommit();
        });
    }
}
