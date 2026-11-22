<?php

namespace App\Modules\DataManagement\Import;

class ImportIdentity
{
    public function institution(array $source): array
    {
        $name = $source['name'] ?? null;
        $pending = !$this->valid($name, 255);

        return ['name' => $pending ? '[Nombre pendiente] Centro Ninox B-'.$source['ninox_id'] : trim($name),
            'issues' => $pending ? [$this->issue('name', 'El centro se cargó con su ID de Ninox y nombre pendiente. El nombre original se conserva completo en la trazabilidad.')] : []];
    }

    public function contract(array $source): array
    {
        $number = $source['contract_code'] ?? null;
        if (is_int($number)) { $number = (string) $number; }
        $name = $source['contract_name'] ?? null;
        $issues = [];
        if (!$this->valid($number, 100)) {
            $number = 'PENDIENTE-NINOX-D-'.$source['ninox_id'];
            $issues[] = $this->issue('contract_code', 'El contrato se cargó con identificador provisional de Ninox; falta completar su número real.');
        }
        if (!$this->valid($name, 160)) {
            $name = '[Nombre pendiente] Contrato Ninox D-'.$source['ninox_id'];
            $issues[] = $this->issue('contract_name', 'El contrato se cargó con nombre pendiente. El valor original se conserva completo en la trazabilidad.');
        }

        return ['number' => trim($number), 'name' => trim($name), 'issues' => $issues];
    }

    public function unresolved(array $identity, object $record, array $mapping): array
    {
        return array_values(array_filter($identity['issues'], function (array $issue) use ($identity, $record, $mapping) {
            $field = $mapping[$issue['field']];
            return $record->$field === $identity[$field];
        }));
    }

    private function valid(mixed $value, int $limit): bool
    {
        return is_string($value) && trim($value) !== '' && mb_strlen(trim($value)) <= $limit;
    }

    private function issue(string $field, string $message): array
    {
        return ['severity' => 'warning', 'code' => 'source_identity_incomplete', 'field' => $field, 'message' => $message];
    }
}
