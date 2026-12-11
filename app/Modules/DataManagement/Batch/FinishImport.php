<?php

namespace App\Modules\DataManagement\Batch;

use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\Operations\{ImportRelations, OperationReport};
use Illuminate\Support\Facades\DB;

class FinishImport
{
    public function execute(DataOperation $run): void
    {
        $groups = app(SnapshotReader::class)->groups(app(SnapshotReader::class)->manifest($run->id));
        $context = $run->context; $issues = $run->issues;
        $relations = app(ImportRelations::class);
        $conflicts = $context['import_conflicts'] ?? [];
        $context['relations'] = match (true) {
            (bool) ($context['activities_only'] ?? false) => isset($groups['K'])
                ? app(\App\Modules\Tickets\Import\LinkNinoxServices::class)->execute()
                    + app(\App\Modules\FieldEngineers\Import\LinkEngineerServices::class)->execute()
                : [],
            (bool) ($context['equipment_only'] ?? false) => $relations->equipmentHistories($groups, $conflicts, $issues),
            default => $relations->execute($groups, $conflicts, $issues),
        };
        $context['files'] = ['available_documents' => DB::table('service_documents')->where('status', 'ready')->count(),
            'missing_documents' => DB::table('service_documents')->where('status', 'missing')->count(),
            'invalid_documents' => DB::table('service_documents')->where('status', 'invalid')->count(),
            'available_catalog_images' => DB::table('ninox_catalog_assets')->where('status', 'ready')->count(),
            'missing_catalog_images' => DB::table('ninox_catalog_assets')->where('status', 'missing')->count(),
            'missing_input_files' => count(array_filter($issues, fn ($issue) => $issue['code'] === 'file_missing_or_invalid')),
            'registered_protocol_files' => DB::table('maintenance_protocol_files')->count(),
            'available_detail_files' => DB::table('service_detail_files')->where('status', 'ready')->count(),
            'pending_detail_files' => DB::table('service_detail_files')->where('status', '!=', 'ready')->count(),
            'scope' => 'Estado actual de archivos, no cantidad de copias nuevas.'];
        $context['batch']['processed'] = $context['batch']['total']; $context['batch']['complete'] = true;
        $applied = array_sum(array_map(fn ($count) => ($count['created'] ?? 0) + ($count['updated'] ?? 0) + ($count['existing'] ?? 0), $run->summary));
        $status = !$applied && collect($issues)->contains('severity', 'error') ? 'failed' : ($issues ? 'completed_with_observations' : 'completed');
        $run->update(['context' => $context, 'issues' => $issues, 'status' => $status, 'step' => 'Finalizado', 'finished_at' => now()]);
        app(OperationReport::class)->write($run);
    }
}
