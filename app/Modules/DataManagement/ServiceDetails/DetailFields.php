<?php

namespace App\Modules\DataManagement\ServiceDetails;

use App\Modules\DataManagement\Support\HistoryValue;
use Illuminate\Validation\ValidationException;

class DetailFields
{
    public const ENTITIES = ['LB' => 'activities', 'OE' => 'service_components', 'WB' => 'service_recommendations', 'SC' => 'service_signatures', 'AD' => 'service_parts'];

    public function normalize(string $code, array $row): array
    {
        $parent = match ($code) {
            'LB' => $row['report_id'] ?? $row['value_5'] ?? null,
            'OE' => $row['service_report'] ?? $row['value_3'] ?? null,
            'WB' => $row['value_2'] ?? null,
            'SC', 'AD' => $row['service_report'] ?? null,
        };
        $fields = match ($code) {
            'LB' => ['description' => $row['description'] ?? $row['value_1'] ?? '',
                'result' => $row['issue_description'] ?? $row['value_3'] ?? null],
            'WB' => ['text' => $row['value_1'] ?? null, 'author' => $row['value_3'] ?? null],
            'OE' => $this->components($row),
            'SC' => ['name' => $row['name'] ?? null, 'title' => $row['title'] ?? null,
                'position' => $row['position'] ?? null, 'client_comment' => $row['client_comment'] ?? null],
            'AD' => ['description' => $row['description'] ?? null, 'globan' => $row['globan'] ?? null,
                'quantity' => $row['quantity'] ?? null, 'local_part_number' => $row['local_part_number'] ?? null,
                'lot_serial_number' => $row['lot_serial_number'] ?? null],
        };
        foreach ($fields as $name => &$value) {
            if ($value !== null && !is_scalar($value)) { throw ValidationException::withMessages([$name => 'Se requiere un valor simple.']); }
            if ($value !== null) { $value = (string) $value; }
            if (strlen($value ?? '') > 60000) { throw ValidationException::withMessages([$name => 'El texto supera el límite seguro.']); }
        }
        unset($value);
        return ['parent' => HistoryValue::single($parent), 'fields' => $fields];
    }

    public function fileFields(string $code, array $row): array
    {
        return match ($code) {
            'LB' => ['activity_photo' => $row['activity_photo'] ?? $row['value_2'] ?? [],
                'issue_photo' => $row['issue_photo'] ?? $row['value_4'] ?? []],
            'OE' => ['image' => $row['image'] ?? $row['value_11'] ?? []],
            'SC' => ['signature' => $row['signature'] ?? []], default => [],
        };
    }

    private function components(array $row): array
    {
        $mapping = ['principal_item' => 'value_1', 'state' => 'value_2', 'component_type' => 'value_4',
            'serial_number' => 'value_5', 'fixed_asset_id' => 'value_6', 'part_number' => 'value_7',
            'local_part_number' => 'value_8', 'description' => 'value_9', 'importation_description' => 'value_10',
            'sap' => 'value_12', 'quantity' => 'value_13'];
        $result = [];
        foreach ($mapping as $field => $legacy) { $result[$field] = $row[$field] ?? $row[$legacy] ?? null; }
        return $result;
    }
}
