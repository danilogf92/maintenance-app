<?php

namespace App\Modules\Services\UI\Controllers;

use App\Modules\Services\UI\HistoricalReportEvidence;
use App\Modules\Workflow\Configuration\Permissions;
use App\Modules\Workflow\Queries\VisibleRecords;

class HistoricalReportEvidenceController
{
    public function __invoke(int $service, ?int $activity = null)
    {
        Permissions::authorize('activities');
        $report = VisibleRecords::query('services')->findOrFail($service);
        abort_unless(HistoricalReportEvidence::available($report), 404);
        abort_if($activity !== null && !in_array($activity, [644, 645, 646], true), 404);
        $path = HistoricalReportEvidence::path($activity === null ? 'report.pdf' : 'activity-'.$activity.'.png');
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $activity === null ? 'application/pdf' : 'image/png',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => 'sandbox',
        ]);
    }
}
