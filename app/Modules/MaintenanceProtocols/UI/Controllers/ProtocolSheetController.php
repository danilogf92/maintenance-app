<?php

namespace App\Modules\MaintenanceProtocols\UI\Controllers;

use App\Modules\MaintenanceProtocols\Queries\ProtocolQuery;
use Illuminate\Contracts\View\View;

class ProtocolSheetController
{
    public function __invoke(int $protocol): View
    {
        return view('maintenance-protocols::sheet', [
            'protocolDetails' => app(ProtocolQuery::class)->details($protocol),
        ]);
    }
}
