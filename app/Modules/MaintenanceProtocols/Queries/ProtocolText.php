<?php

namespace App\Modules\MaintenanceProtocols\Queries;

class ProtocolText
{
    public static function display(mixed $value): string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) { return 'Sin dato recibido'; }
        if (is_bool($value)) { return $value ? 'Sí' : 'No'; }
        if (is_array($value)) {
            return $value ? implode(', ', array_map(fn ($item) => self::display($item), $value)) : 'Sin referencias';
        }
        return is_scalar($value) ? (string) $value : 'Formato pendiente de revisión';
    }
}
