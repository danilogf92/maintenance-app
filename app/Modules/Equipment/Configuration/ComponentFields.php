<?php

namespace App\Modules\Equipment\Configuration;

class ComponentFields
{
    public const LABELS = [
        'ninox_id' => 'ID de componente en Ninox',
        'related_equipment' => 'ID de equipo en Ninox',
        'component_type' => 'Tipo de componente',
        'component_description_factory' => 'Descripción de fábrica',
        'component_local_customs_description' => 'Descripción aduana / local',
        'serial_number' => 'Serie / lote / revisión',
        'global_part_number' => 'N.º de parte global',
        'value_5' => 'N.º de parte local',
        'component_status' => 'Estado',
        'is_principal_component' => 'Componente principal',
        'fabricacion_date' => 'Fecha de fabricación',
        'active_protocol' => 'Protocolo activo (Ninox)',
        'component_protocol' => 'Protocolos del componente (Ninox)',
        'import_protocol' => 'Importar protocolo',
        'destination_of_component_if_defective' => 'Destino si está defectuoso (Ninox)',
        'hystoric_equipment_destination_when_loaned' => 'Historial de préstamo (Ninox)',
        'medical_centers_to_loan' => 'Centro médico de destino (Ninox)',
        'notes_related_to_component' => 'Notas',
        'send_to_reports' => 'Enviar a reportes',
        'search_for_part_number_match' => 'Buscar coincidencia por número de parte',
        'value_4' => 'Bloqueo',
    ];
}
