<?php

namespace App\Modules\Equipment\UI;

use App\Modules\Equipment\Configuration\{Fields, Tabs, Layout};

class EquipmentEditor
{
    public static function configuration(bool $readOnly = false): array
    {
        $tabs = Tabs::definitions(); $fields = Fields::definitions();
        $used = collect($tabs)->flatMap(fn ($tab) => collect($tab['sections'] ?? [])->pluck('fields')->flatten())->all();
        if (count($used) !== count(array_unique($used)) || array_diff(array_keys($fields), $used) || array_diff($used, array_keys($fields))) {
            throw new \LogicException('Cada campo de Equipos debe aparecer una vez en Tabs.php.');
        }
        if ($readOnly) {
            $tabs['general']['sections'] = [];
        }

        return ['editorTabs' => $tabs, 'editorFields' => $fields, 'editorLayoutStyle' => Layout::styles()];
    }
}
