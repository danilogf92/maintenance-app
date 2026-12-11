<?php

namespace App\Modules\Equipment\Queries;

use App\Modules\Equipment\Models\EquipmentComponent;
use Illuminate\Support\Collection;

class PrincipalComponent
{
    public static function matches(Collection $components, string|int|null $selectedId): Collection
    {
        if ($selectedId !== null && $selectedId !== '') {
            return $components->filter(fn (EquipmentComponent $component) => (string) $component->id === (string) $selectedId);
        }

        return $components->filter(function (EquipmentComponent $component) {
            $flag = $component->import_payload['is_principal_component'] ?? null;

            return $flag === true || (is_string($flag) && in_array(mb_strtolower(trim($flag)), ['si', 'sí'], true));
        });
    }

    public static function status(Collection $matches): ?string
    {
        $status = $matches->count() === 1 ? ($matches->first()->import_payload['component_status'] ?? null) : null;

        return is_string($status) && trim($status) !== '' ? trim($status) : null;
    }
}
