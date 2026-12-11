<?php

namespace App\Modules\TechnicalReports\UI;

use App\Modules\Workflow\Queries\VisibleRecords;

class ReportEvidenceController
{
    public function __invoke(int $report, int $revision, string $section, int $row, int $photo)
    {
        $record = VisibleRecords::query('technical_reports')->findOrFail($report);
        abort_unless((int) $record->revision === $revision && in_array($section, ['activities', 'components'], true), 404);
        $source = $record->snapshot['data'][$section][$row]['photos'][$photo]['src'] ?? '';
        abort_unless(is_string($source) && preg_match('~\Adata:(image/(?:jpeg|png|webp));base64,~', $source, $matches), 404);
        $image = base64_decode(substr($source, strlen($matches[0])), true);
        abort_unless($image !== false && $image !== '', 404);

        return response($image, 200, [
            'Content-Type' => $matches[1],
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
