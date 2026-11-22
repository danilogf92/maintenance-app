<?php

namespace App\Modules\DataManagement\Operations;

use App\Modules\DataManagement\Actions\ResolveEquipmentAssignments;
use App\Modules\DataManagement\Models\DataOperation;
use Illuminate\Support\Facades\{DB, Storage};

class ImportSource
{
    public function execute(DataOperation $run): void
    {
        $run->update(['step' => 'Leyendo la carpeta de origen']);
        $snapshot = app(SourceSnapshot::class)->create($run); $groups = $snapshot['groups'];
        $issues = $snapshot['issues']; $summary = []; $conflicts = [];
        $context = $run->context + ['source' => app(SourceConnection::class)->label()];
        $context['entity_labels'] = [];
        foreach ($groups as $code => $group) {
            $context['entity_labels'][$group['entity'] ?? 'source_'.$code] = $group['name'];
        }
        foreach (['A', 'B', 'N', 'O', 'C', 'F', 'K', 'T', 'QC', 'RC', 'D', 'DB'] as $code) {
            if (!isset($groups[$code])) { continue; }
            $group = $groups[$code]; $entity = $group['entity'];
            $run->update(['step' => 'Importando '.$group['name']]);
            if ($code === 'DB' && ($summary['maintenance_contracts']['conflict'] ?? 0) > 0) {
                $summary[$entity] = ['read' => count($group['rows']), 'pending' => count($group['rows'])];
                $issues[] = $this->issue($entity, 'contract_parent_conflict', 'Resuelve los contratos en conflicto antes de cargar sus asociaciones.');
                continue;
            }
            try {
                $result = app(ImportRows::class)->execute($code, $group, $groups, $run->requested_by);
                $summary[$entity] = $result['counts']; $issues = [...$issues, ...$result['issues']];
                $conflicts[$entity] = array_column(array_filter($result['issues'], fn ($issue) => $issue['code'] === 'source_conflict'), 'source_id');
            } catch (\Throwable $exception) {
                $summary[$entity] = ['read' => count($group['rows']), 'rejected' => count($group['rows'])];
                $issues[] = $this->issue($entity, 'source_validation_failed', 'La estructura no cumple las reglas del adaptador. Revisa tipos, fechas y adjuntos de esta fuente.', 'error');
                if ($exception instanceof \Illuminate\Validation\ValidationException) {
                    $issues[array_key_last($issues)]['field'] = array_key_first($exception->errors());
                }
            }
            $run->update(compact('summary', 'issues', 'context'));
        }
        if (isset($groups['GB'], $groups['HB'])) {
            try { $summary += app(ImportProtocolSource::class)->execute($groups['GB'], $groups['HB']); }
            catch (\Throwable) {
                foreach (['GB', 'HB'] as $code) { $summary[$groups[$code]['entity']] = ['read' => count($groups[$code]['rows']), 'rejected' => count($groups[$code]['rows'])]; }
                $issues[] = $this->issue('maintenance_protocols', 'protocol_validation_failed', 'Revisa los pasos, sus relaciones recíprocas y los adjuntos del protocolo.', 'error');
            }
        } elseif (isset($groups['GB']) || isset($groups['HB'])) {
            $issues[] = $this->issue('maintenance_protocols', 'protocol_source_incomplete', 'Se necesitan protocolos y pasos para validar la carga conjunta.');
        }
        foreach ($groups as $code => $group) {
            if (!$group['entity']) {
                $summary['source_'.$code] = ['read' => count($group['rows']), 'pending' => count($group['rows'])];
                $issues[] = $this->issue($group['name'], 'adapter_pending', 'Fuente detectada sin adaptador operativo. No se asignó a otra entidad por similitud de nombre.');
            }
        }
        $run->update(compact('summary', 'issues', 'context'));
        $run->update(['step' => 'Verificando relaciones y archivos']);
        $context['relations'] = app(ImportRelations::class)->execute($groups, $conflicts, $issues);
        $context['files'] = ['available_documents' => DB::table('service_documents')->where('status', 'ready')->count(),
            'missing_documents' => DB::table('service_documents')->where('status', 'missing')->count(),
            'invalid_documents' => DB::table('service_documents')->where('status', 'invalid')->count(),
            'available_catalog_images' => DB::table('ninox_catalog_assets')->where('status', 'ready')->count(),
            'missing_catalog_images' => DB::table('ninox_catalog_assets')->where('status', 'missing')->count(),
            'invalid_catalog_images' => DB::table('ninox_catalog_assets')->where('status', 'invalid')->count(),
            'registered_protocol_files' => DB::table('maintenance_protocol_files')->count(),
            'missing_input_files' => count(array_filter($issues, fn ($issue) => $issue['code'] === 'file_missing_or_invalid')),
            'scope' => 'Estado de documentos y catálogos después de la operación, referencias de protocolos y archivos de origen pendientes. No es una cuenta de copias nuevas.'];
        $run->update(compact('summary', 'issues', 'context'));
    }

    private function issue(string $entity, string $code, string $message, string $severity = 'warning'): array
    {
        return compact('severity', 'entity', 'code', 'message');
    }
}
