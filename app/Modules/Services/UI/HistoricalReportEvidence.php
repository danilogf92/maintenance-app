<?php

namespace App\Modules\Services\UI;

use App\Modules\Services\Models\Service;

class HistoricalReportEvidence
{
    public const CODE = 'FIX.EC.260327.2239-1';

    public static function available(Service $service): bool
    {
        $source = $service->ninoxImport;
        return $source?->ninox_table === 'K' && ($source->payload['report_code'] ?? null) === self::CODE
            && is_file(self::path('report.pdf'));
    }

    public static function path(string $file): string
    {
        return base_path('data/report-originals/'.self::CODE.'/'.$file);
    }

    public static function activities(): array
    {
        return json_decode(file_get_contents(self::path('activities.json')), true, 32, JSON_THROW_ON_ERROR);
    }
}
