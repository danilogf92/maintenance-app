<?php

namespace App\Modules\DataManagement\Batch;

use Illuminate\Support\Facades\Storage;

class SnapshotReader
{
    public function manifest(string $id): array
    {
        return json_decode(Storage::disk('local')->get('data-management/operations/'.$id.'/input/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public function window(array $group, int $offset, int $limit = 20): array
    {
        $stream = fopen($group['directory'].'/records.jsonl', 'rb'); $rows = [];
        try {
            if (fseek($stream, $offset) !== 0) { throw new \RuntimeException('No se pudo continuar la lectura congelada.'); }
            while (count($rows) < $limit && ($line = fgets($stream)) !== false) {
                if (trim($line) !== '') { $rows[] = json_decode($line, true, 512, JSON_THROW_ON_ERROR); }
            }
            $next = ftell($stream); $done = feof($stream) || $next >= filesize($group['directory'].'/records.jsonl');
        } finally { fclose($stream); }
        return compact('rows', 'next', 'done');
    }

    public function groups(array $manifest): array
    {
        $groups = $manifest['groups'];
        foreach ($groups as &$group) {
            $group['rows'] = [];
            foreach (new \SplFileObject($group['directory'].'/records.jsonl') as $line) {
                if (trim($line) === '') { continue; }
                $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR); $group['rows'][(string) $row['ninox_id']] = $row;
            }
        }
        unset($group); return $groups;
    }
}
