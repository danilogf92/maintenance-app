<?php

namespace App\Modules\DataManagement\ServiceDetails;

use App\Modules\DataManagement\Support\HistoryValue;
use App\Modules\Services\Models\NinoxServiceImport;

class ActivityParents
{
    public function forRows(array $rows): array
    {
        $targets = [];
        foreach ($rows as $row) {
            $reference = $row['report_id'] ?? $row['value_5'] ?? null;
            if (HistoryValue::references($reference) === []) {
                $targets[(string) $row['ninox_id']] = true;
            }
        }
        if (!$targets) {
            return [];
        }

        $parents = [];
        $imports = NinoxServiceImport::where('ninox_table', 'K')->whereNotNull('service_id')
            ->select(['id', 'ninox_id', 'payload'])->lazyById(100);
        foreach ($imports as $import) {
            $ids = HistoryValue::references($import->payload['activities_findings'] ?? null) ?? [];
            foreach ($ids as $id) {
                if (isset($targets[$id])) {
                    $parents[$id] = array_key_exists($id, $parents) ? null : (string) $import->ninox_id;
                }
            }
        }

        return $parents;
    }
}
