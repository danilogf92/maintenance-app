<?php

namespace App\Modules\DataManagement\Operations;

use App\Modules\MaintenanceProtocols\Import\{ProtocolSource, ImportProtocols};
use Illuminate\Support\Facades\DB;

class ImportProtocolSource
{
    public function execute(array $protocols, array $steps): array
    {
        $directory = $protocols['directory']; $files = [];
        copy($directory.'/records.jsonl', $directory.'/protocols.jsonl');
        copy($steps['directory'].'/records.jsonl', $directory.'/steps.jsonl');
        app('files')->ensureDirectoryExists($directory.'/images');
        foreach ($steps['rows'] as $row) {
            foreach ($row['image_suggested_report'] ?? [] as $reference) {
                $extension = strtolower(pathinfo($reference['name'], PATHINFO_EXTENSION));
                if (!in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'pdf'], true)) { throw new \RuntimeException('Adjunto incompatible.'); }
                $path = 'images/'.$reference['sha256'].'.'.$extension;
                $source = ($steps['source_directory'] ?? $steps['directory']).'/'.$reference['path'];
                if (!is_file($source) || !copy($source, $directory.'/'.$path)) { throw new \RuntimeException('Falta un adjunto del protocolo.'); }
                $files[] = ['step_source_id' => $row['ninox_id'], 'sha256' => $reference['sha256'], 'name' => $reference['name'], 'path' => $path];
            }
        }
        file_put_contents($directory.'/images.json', json_encode($files, JSON_THROW_ON_ERROR));
        $source = app(ProtocolSource::class)->read($directory); $before = [];
        foreach (['maintenance_protocols', 'maintenance_protocol_steps'] as $entity) {
            $before[$entity] = DB::table($entity)->pluck('source_id')->all();
        }
        app(ImportProtocols::class)->execute($source, $directory); $summary = [];
        foreach (['maintenance_protocols' => $protocols, 'maintenance_protocol_steps' => $steps] as $entity => $group) {
            $existing = count(array_intersect(array_map('strval', array_keys($group['rows'])), array_map('strval', $before[$entity])));
            $summary[$entity] = ['read' => count($group['rows']), 'created' => count($group['rows']) - $existing, 'existing' => $existing];
        }
        return $summary;
    }
}
