<?php
namespace App\Modules\DataManagement\Operations;

class SourceConnection
{
    public function label(): string
    {
        $path = base_path('data/source-connection.json');
        if (is_file($path) && filesize($path) < 8192) {
            $data = json_decode(file_get_contents($path), true);
            if (is_string($data['source'] ?? null)) { return $data['source']; }
        }
        return config('data-management.source_root');
    }
}
