<?php

namespace App\Modules\Services\UI\Controllers;

use App\Modules\Workflow\Configuration\Permissions;
use App\Modules\Workflow\Queries\VisibleRecords;
use Illuminate\Support\Facades\{DB, Storage};

class DetailFileController
{
    public function __invoke(int $service, int $file)
    {
        Permissions::authorize('services'); VisibleRecords::query('services')->findOrFail($service);
        $record = DB::table('service_detail_files as f')->join('service_detail_imports as i', 'i.id', '=', 'f.service_detail_import_id')
            ->where('i.service_id', $service)->where('f.id', $file)->where('f.status', 'ready')->select('f.*','i.source_table')->first();
        abort_unless($record, 404);
        if ($record->source_table === 'LB') { Permissions::authorize('activities'); }
        abort_unless(preg_match('~^service-details/[0-9]+/(activity_photo|issue_photo|image)/[a-f0-9]{64}$~D', $record->path ?? ''), 404);
        $disk = Storage::disk('local'); $path = realpath($disk->path($record->path)); $root = realpath($disk->path(''));
        abort_unless($path && $root && str_starts_with($path, $root.DIRECTORY_SEPARATOR) && is_file($path), 404);
        return response()->download($path, $record->name, ['Content-Type' => $record->mime,
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
