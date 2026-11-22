<?php

namespace App\Modules\TechnicalReports\Queries;

use App\Modules\Activities\Actions\PrivatePhotos;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceDetailData
{
    public function components(int $serviceId, int &$size): array
    {
        $records = DB::table('service_components')->where('service_id', $serviceId)->orderBy('id')->limit(201)->get();
        if ($records->count() > 200) { throw ValidationException::withMessages(['service_id' => 'El informe supera 200 componentes.']); }
        return $records->map(function ($component) use (&$size) {
            $description = array_filter([$component->component_type, $component->description,
                $component->serial_number ? 'Serie: '.$component->serial_number : null,
                $component->fixed_asset_id ? 'Activo fijo: '.$component->fixed_asset_id : null,
                $component->part_number ? 'Parte: '.$component->part_number : null,
                $component->local_part_number ? 'Parte local: '.$component->local_part_number : null,
                $component->importation_description, $component->sap ? 'SAP: '.$component->sap : null,
                $component->principal_item !== null ? 'Principal: '.$component->principal_item : null], fn ($v) => $v !== null && $v !== '');
            $files = DB::table('service_detail_files as f')->join('service_detail_imports as i', 'i.id', '=', 'f.service_detail_import_id')
                ->where('i.entity', 'service_components')->where('i.record_id', $component->id)->where('f.status', 'ready')
                ->whereNotNull('f.preview_path')->orderBy('f.id')->limit(4)->get();
            $photos = [];
            foreach ($files as $file) {
                $image = PrivatePhotos::image($file->preview_path); $size += strlen($image);
                if ($size > 8 * 1024 * 1024) { throw ValidationException::withMessages(['service_id' => 'Las imágenes del informe superan 8 MiB.']); }
                $photos[] = ['src' => $image, 'caption' => $component->code];
            }
            return ['description' => implode("\n", $description), 'result' => implode(' · ', array_filter([
                $component->state !== null ? 'Estado: '.$component->state : null,
                $component->quantity !== null ? 'Cantidad: '.$component->quantity : null])), 'photos' => $photos];
        })->all();
    }

    public function recommendations(int $serviceId): array
    {
        return DB::table('service_recommendations')->where('service_id', $serviceId)->orderBy('id')->get()
            ->map(fn ($row) => ($row->text ?? '').($row->author ? ' · Autor: '.$row->author : ''))->all();
    }
}
