<?php

namespace App\Modules\Equipment\Configuration;

class Tabs
{
    public static function definitions(): array
    {
        return ['general' => ['label' => 'General', 'icon' => 'cpu', 'view' => 'equipment::general-assignment', 'sections' => [
            ['title' => 'Identificación', 'fields' => ['name', 'serial', 'brand_id', 'equipment_model_id']],
            ['title' => 'Estado y responsable', 'fields' => ['principal_component_id', 'status', 'ninox_advisor_override', 'sales_advisor_id'], 'widths' => ['sales_advisor_id' => 'full']]]],
            'location' => ['label' => 'Ubicación', 'icon' => 'map-pin', 'sections' => [
                ['fields' => ['client_id', 'institution_id', 'location'], 'columns' => 1]]],
            'received' => ['label'=>'Detalles','icon'=>'file-text','sections'=>[],'view'=>'equipment::received'],
            'maintenance' => ['label' => 'Mantenimiento', 'icon' => 'calendar', 'sections' => [], 'view' => 'equipment::maintenance'],
            'relationships' => ['label' => 'Relaciones', 'icon' => 'users', 'relation' => 'equipment'],
            'planning' => ['label' => 'Planificación', 'icon' => 'calendar', 'relation' => 'maintenance_plans'],
            'tickets' => ['label' => 'Tickets', 'icon' => 'ticket', 'relation' => 'tickets']];
    }
}
