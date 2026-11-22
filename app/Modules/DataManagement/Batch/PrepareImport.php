<?php

namespace App\Modules\DataManagement\Batch;

use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\Operations\{SourceSnapshot, SourceConnection};
use App\Modules\DataManagement\Jobs\ProcessImportBatch;
use Illuminate\Support\Facades\{DB, Storage};

class PrepareImport
{
    public const ORDER = ['A','B','N','O','C','F','K','T','QC','RC','D','DB','GBHB','LB','OE','WB'];

    public function execute(DataOperation $run): void
    {
        $queueConnection = config('queue.connections.database.connection') ?: DB::getDefaultConnection();
        if ($queueConnection !== DB::getDefaultConnection()) { throw new \RuntimeException('La cola de importación debe usar la misma conexión de base de datos que el proyecto.'); }
        $run->update(['step' => 'Preparando registros del origen sin copiar adjuntos']);
        $snapshot = app(SourceSnapshot::class)->create($run, false); $summary = []; $total = 0; $pending = 0;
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
