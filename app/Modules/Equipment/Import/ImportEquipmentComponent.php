<?php

namespace App\Modules\Equipment\Import;

use App\Modules\DataManagement\Support\HistoryValue;
use App\Modules\Equipment\Models\{EquipmentComponent, ReceivedEquipment};
use Illuminate\Support\Str;

class ImportEquipmentComponent
{
    public function execute(array $row, string $root): array
    {
        $sourceId = (string) $row['ninox_id'];
        $parent = HistoryValue::single($row['related_equipment'] ?? null);
        $received = $parent ? ReceivedEquipment::where('source_table', 'C')->where('source_id', $parent)->first() : null;
        if (!$received || !$received->equipment()->exists()) {
            return ['status' => 'pending', 'issues' => [[
                'severity' => 'warning', 'code' => 'component_equipment_pending', 'field' => 'related_equipment',
                'message' => $parent ? 'El equipo Ninox '.$parent.' todavía no está disponible.' : 'El componente no tiene una referencia única a un equipo.',
            ]]];
        }

        $matches = EquipmentComponent::where('source_id', $sourceId)->lockForUpdate()->get();
        if ($matches->contains(fn ($component) => (int) $component->equipment_id !== (int) $received->equipment_id)) {
            return ['status' => 'conflict'];
        }
        $component = $matches->first();
        $new = !$component;
        if ($new) {
            $name = $row['component_type'] ?? null;
            $description = $row['component_description_factory'] ?? null;
            $localDescription = $row['component_local_customs_description'] ?? null;
            $serial = trim((string) ($row['serial_number'] ?? ''));
            $component = new EquipmentComponent([
                'source_id' => $sourceId,
                'name' => Str::limit(trim((string) $name) ?: (trim((string) $description) ?: (trim((string) $localDescription) ?: 'Componente Ninox '.$sourceId)), 160, ''),
                'serial' => $serial === '' ? null : Str::limit($serial, 100, ''),
            ]);
            $component->equipment_id = $received->equipment_id;
        } elseif ($component->import_payload !== null && $component->import_payload !== $row) {
            return ['status' => 'conflict'];
        }

        $photos = $component->import_photos ?? [];
        $issues = [];
        $references = $row['component_image'] ?? [];
        foreach (is_array($references) ? $references : [$references] as $reference) {
            $photo = app(EquipmentComponentPhoto::class)->store($reference, $root, $sourceId);
            if (!$photo) {
                $issues[] = ['severity' => 'warning', 'code' => 'file_missing_or_invalid', 'field' => 'component_image',
                    'message' => 'No se pudo verificar una foto del componente. Revisa la ruta, el formato y el SHA-256 de la exportación.'];
                continue;
            }
            $photos[$photo['hash']] = $photo;
        }

        $changed = $component->import_payload === null || ($component->import_photos ?? []) !== $photos;
        if ($new || $changed) {
            $component->import_payload = $row;
            $component->import_photos = $photos;
            $component->save();
        }

        return ['status' => $new ? 'created' : ($changed ? 'updated' : 'existing'), 'issues' => $issues];
    }
}
