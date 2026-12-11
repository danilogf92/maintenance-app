<?php

namespace App\Modules\Equipment\UI\Controllers;

use App\Modules\Equipment\Import\EquipmentComponentPhoto;
use App\Modules\Equipment\Models\EquipmentComponent;
use App\Modules\Workflow\Configuration\Permissions;
use Illuminate\Support\Facades\Storage;

class ComponentPhotoController
{
    public function __invoke(EquipmentComponent $component, string $hash)
    {
        Permissions::authorize('equipment');
        $photo = ($component->import_photos ?? [])[$hash] ?? null;
        abort_unless($photo && preg_match('/^[1-9][0-9]{0,19}$/D', (string) $component->source_id)
            && in_array($photo['mime'], EquipmentComponentPhoto::TYPES, true), 404);
        $path = EquipmentComponentPhoto::path($component->source_id, $hash);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, ['Content-Type' => $photo['mime'], 'X-Content-Type-Options' => 'nosniff']);
    }
}
