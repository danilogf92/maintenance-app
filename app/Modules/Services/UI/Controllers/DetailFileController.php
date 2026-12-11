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
        abort_unless(preg_match('~^service-details/[0-9]+/(activity_photo|issue_photo|image|signature)/[a-f0-9]{64}$~D', $record->path ?? ''), 404);
        $disk = Storage::disk('local'); $path = realpath($disk->path($record->path)); $root = realpath($disk->path(''));
        abort_unless($path && $root && str_starts_with($path, $root.DIRECTORY_SEPARATOR) && is_file($path), 404);
        if (request()->boolean('inline')) {
            abort_unless(in_array($record->mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);
            $mime = $record->mime;
            $preview = $record->preview_path ?? '';
            if (preg_match('~^service-photos/[0-9]+/NX-[0-9]+-[a-f0-9]{64}\.jpg$~D', $preview)) {
                $candidate = realpath($disk->path($preview));
                if ($candidate && str_starts_with($candidate, $root.DIRECTORY_SEPARATOR) && is_file($candidate)) {
                    $path = $candidate;
                    $mime = 'image/jpeg';
                }
            }

            return response()->file($path, [
                'Content-Type' => $mime,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => 'sandbox',
            ]);
        }

        return response()->download($path, $record->name, ['Content-Type' => $record->mime,
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
