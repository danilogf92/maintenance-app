<?php

namespace App\Modules\Tickets\UI;

use App\Modules\Tickets\Configuration\{Fields, Tabs, Layout};

class TicketEditor
{
    public static function configuration(bool $creating = false): array
    {
        $tabs = Tabs::definitions(); $fields = Fields::definitions();
        $used = collect($tabs)->flatMap(fn ($tab) => collect($tab['sections'] ?? [])->pluck('fields')->flatten())->all();
        if (count($used) !== count(array_unique($used)) || array_diff(array_keys($fields), $used) || array_diff($used, array_keys($fields))) {
            throw new \LogicException('Cada campo de Tickets debe aparecer una vez en Tabs.php.');
        }
        if ($creating) {
            $tabs = ['general' => [
                'label' => 'Nuevo ticket', 'icon' => 'ticket',
                'sections' => [
                    ['fields' => ['subject', 'description', 'equipment_id', 'technician_id', 'priority', 'due_at'],
                        'widths' => ['subject' => 'full', 'description' => 'full', 'equipment_id' => 'full']],
                ],
                'footer' => 'tickets::create-actions',
            ]];
        }

        return ['editorTabs' => $tabs, 'editorFields' => $fields, 'editorLayoutStyle' => Layout::styles()];
    }
}
