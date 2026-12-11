<?php

namespace App\Modules\Equipment\Import;

use Illuminate\Support\Facades\Storage;

class EquipmentComponentPhoto
{
    public const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function store(mixed $reference, string $root, string $sourceId): ?array
    {
        if (!is_array($reference)) {
            return null;
        }
        $hash = $reference['sha256'] ?? null;
        $relative = $reference['path'] ?? null;
        $prefix = 'files/component_image/'.$sourceId.'/';
        if (!is_string($hash) || !preg_match('/^[a-f0-9]{64}$/D', $hash)
            || !is_string($relative) || !str_starts_with($relative, $prefix)) {
            return null;
        }
        $name = substr($relative, strlen($prefix));
        if ($name === '' || in_array($name, ['.', '..'], true) || strpbrk($name, "/\\\0") !== false) {
            return null;
        }

        $base = realpath($root);
        $source = $base ? realpath($base.'/'.$relative) : false;
        $disk = Storage::disk('local');
        $path = self::path($sourceId, $hash);
        $destination = $disk->path($path);
        if (is_file($destination) && hash_file('sha256', $destination) === $hash) {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($destination);
            return in_array($mime, self::TYPES, true) ? compact('name', 'hash', 'mime') : null;
        }
        if (!$source || !str_starts_with($source, $base.DIRECTORY_SEPARATOR) || !is_file($source)
            || filesize($source) > 100 * 1024 * 1024) {
            return null;
        }

        $disk->makeDirectory(dirname($path));
        $temporary = tempnam(dirname($destination), 'photo-');
        if ($temporary === false) {
            throw new \RuntimeException('No se pudo preparar el archivo del componente.');
        }
        try {
            if (!copy($source, $temporary)) {
                throw new \RuntimeException('No se pudo copiar la foto del componente.');
            }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporary);
            if (hash_file('sha256', $temporary) !== $hash || !in_array($mime, self::TYPES, true)) {
                return null;
            }
            if (!rename($temporary, $destination)) {
                throw new \RuntimeException('No se pudo guardar la foto del componente.');
            }
            return compact('name', 'hash', 'mime');
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    public static function path(string $sourceId, string $hash): string
    {
        return 'equipment-component-photos/'.$sourceId.'/'.$hash;
    }
}
