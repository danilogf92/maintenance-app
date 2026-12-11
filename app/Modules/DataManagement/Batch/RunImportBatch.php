<?php

namespace App\Modules\DataManagement\Batch;

use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\Operations\{ImportRows, ImportProtocolSource};
use Illuminate\Support\Facades\Storage;

class RunImportBatch
{
    public function execute(DataOperation $run): bool
    {
        $reader = app(SnapshotReader::class); $manifest = $reader->manifest($run->id);
        $context = $run->context; $progress = $context['batch']; $summary = $run->summary; $issues = $run->issues;
        $order = PrepareImport::ORDER;
        while ($progress['phase'] < count($order)) {
            $code = $order[$progress['phase']];
            if ($code === 'GBHB' && (isset($manifest['groups']['GB']) || isset($manifest['groups']['HB']))) { break; }
            if (isset($manifest['groups'][$code]['entity'])) { break; }
            $progress['phase']++;
        }
        if ($progress['phase'] >= count($order)) { app(FinishImport::class)->execute($run); return true; }
        $code = $order[$progress['phase']];
        if ($code === 'GBHB') {
            $present = array_intersect_key($manifest['groups'], array_flip(['GB','HB']));
            $groups = $reader->groups(['groups' => $present]);
            if (count($groups) === 2) {
                $result = app(ImportProtocolSource::class)->execute($groups['GB'], $groups['HB']);
                foreach ($result as $entity => $counts) { $summary[$entity] = $counts; }
            } else {
                foreach ($present as $group) { $summary[$group['entity']] = ['read' => $group['count'], 'pending' => $group['count']]; }
                $issues[] = ['severity' => 'warning', 'entity' => 'maintenance_protocols', 'code' => 'protocol_source_incomplete',
                    'message' => 'Se requieren protocolos y pasos para validar sus relaciones.'];
            }
            $progress['processed'] += array_sum(array_column($present, 'count')); $progress['phase']++; $progress['offset'] = 0;
        } else {
            $group = $manifest['groups'][$code];
            $window = $reader->window($group, $progress['offset'], 20);
            $temporary = 'data-management/operations/'.$run->id.'/input/batch-'.$progress['sequence'];
            Storage::disk('local')->put($temporary.'/records.jsonl', implode("\n", array_map(fn ($row) => json_encode($row, JSON_THROW_ON_ERROR), $window['rows']))."\n");
            $group['rows'] = $window['rows']; $group['batch_directory'] = Storage::disk('local')->path($temporary);
            $groups = $manifest['groups'];
            if ($code === 'O' && isset($groups['N'])) { $groups['N'] = $reader->groups(['groups' => ['N' => $groups['N']]])['N']; }
            try {
                if ($code === 'DB' && ($summary['maintenance_contracts']['conflict'] ?? 0) > 0) {
                    $result = ['counts' => ['read' => count($window['rows']), 'pending' => count($window['rows'])],
                        'issues' => [['severity' => 'warning', 'entity' => $group['entity'], 'code' => 'contract_parent_conflict',
                            'message' => 'Resuelve los contratos en conflicto antes de cargar sus asociaciones.']]];
                } else { $result = app(ImportRows::class)->execute($code, $group, $groups, $run->requested_by); }
            }
            finally { Storage::disk('local')->deleteDirectory($temporary); }
            $entity = $group['entity'];
            foreach ($result['counts'] as $key => $number) { $summary[$entity][$key] = ($summary[$entity][$key] ?? 0) + $number; }
            $issues = [...$issues, ...$result['issues']];
            $context['staged_records_created'] = ($context['staged_records_created'] ?? 0) + ($result['metadataCreated'] ?? 0);
            foreach ($result['issues'] as $issue) {
                if ($issue['code'] === 'source_conflict') { $context['import_conflicts'][$entity][] = $issue['source_id']; }
            }
            $progress['processed'] += count($window['rows']);
            $progress['offset'] = $window['done'] ? 0 : $window['next'];
            if ($window['done']) { $progress['phase']++; }
        }
        $progress['sequence']++; $progress['completed_batches']++;
        $context['batch'] = $progress;
        $run->update(['context' => $context, 'summary' => $summary, 'issues' => $issues,
            'step' => 'Procesados '.$progress['processed'].' de '.$progress['total'].' registros · '.$progress['completed_batches'].' lotes guardados']);
        return false;
    }
}
