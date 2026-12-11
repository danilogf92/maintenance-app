<?php

namespace App\Modules\DataManagement\Operations;

use App\Modules\DataManagement\Actions\ResolveEquipmentAssignments;

class ImportRelations
{
    public function execute(array $groups, array $conflicts, array &$issues): array
    {
        $results = [];
        foreach ([\App\Modules\Tickets\Import\LinkNinoxServices::class, \App\Modules\Equipment\Import\LinkEquipmentTickets::class,
            \App\Modules\FieldEngineers\Import\LinkEngineerTickets::class, \App\Modules\FieldEngineers\Import\LinkEngineerServices::class] as $action) {
            foreach (app($action)->execute() as $key => $value) {
                $results[$key] = is_array($value) ? count($value) : $value;
                if (str_contains($key, 'conflict') && !empty($value)) {
                    $issues[] = ['severity' => 'warning', 'entity' => 'relations', 'code' => $key,
                        'message' => 'Hay relaciones contradictorias. Se conservaron para revisión.'];
                }
                if (str_contains($key, 'pending') && !empty($value)) {
                    $issues[] = ['severity' => 'warning', 'entity' => 'relations', 'code' => $key,
                        'message' => 'Hay vínculos pendientes de resolver. Revisa los identificadores de origen y sus entidades relacionadas.'];
                }
            }
        }
        app(\App\Modules\Equipment\Import\ConfirmCatalogLinks::class)->execute();
        return $results + $this->equipmentHistories($groups, $conflicts, $issues);
    }

    public function equipmentHistories(array $groups, array $conflicts, array &$issues): array
    {
        $results = [];
        if (isset($groups['QC'], $groups['RC'])) {
            $links = app(ResolveEquipmentAssignments::class)->execute([
                'equipment_institution_histories' => $groups['QC']['rows'], 'equipment_client_histories' => $groups['RC']['rows']], $conflicts);
            $results['equipment_linked'] = count(array_filter($links, fn ($link) => $link['status'] === 'linked'));
            $results['equipment_pending'] = count(array_filter($links, fn ($link) => in_array($link['status'], ['pending', 'conflict'], true)));
            foreach ($links as $link) {
                if (!in_array($link['status'], ['pending', 'conflict'], true)) { continue; }
                $issues[] = ['severity' => 'warning', 'entity' => 'equipment', 'source_id' => $link['source_id'],
                    'field' => $link['column'], 'code' => $link['reason'],
                    'message' => \App\Modules\DataManagement\Configuration\HistoryIssues::message($link['reason'])];
            }
        } elseif (isset($groups['C'])) {
            $issues[] = ['severity' => 'warning', 'entity' => 'equipment', 'code' => 'histories_missing',
                'message' => 'Faltan QC o RC. No se resolvieron automáticamente las asignaciones actuales de equipos.'];
        }
        return $results;
    }
}
