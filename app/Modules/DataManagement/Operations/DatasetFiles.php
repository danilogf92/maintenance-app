<?php

namespace App\Modules\DataManagement\Operations;

use Illuminate\Support\Facades\Storage;

class DatasetFiles
{
    private const EXCLUDED = ['data-management', 'livewire-tmp', 'report-previews'];

    public function files(string $diskName): \Generator
    {
        $root = rtrim(Storage::disk($diskName)->path(''), DIRECTORY_SEPARATOR);
        // An unused public disk may not have been created yet.
        if (!file_exists($root) && !is_link($root)) { return; }
        if (is_link($root)) { $this->fail($diskName, '.', 'storage_link_not_allowed'); }
        yield from $this->walk($diskName, $root, '');
    }

    private function walk(string $diskName, string $root, string $relative): \Generator
    {
        $directory = $root.($relative === '' ? '' : DIRECTORY_SEPARATOR.$relative);
        if (!is_dir($directory) || !is_readable($directory)) {
            $this->fail($diskName, $relative, 'storage_directory_unreadable');
        }
        try {
            $entries = new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS);
            foreach ($entries as $entry) {
                $path = ($relative === '' ? '' : $relative.'/').$entry->getFilename();
                // Prune before descending, including excluded links and inaccessible folders.
                if ($diskName === 'local' && $relative === '' && in_array($entry->getFilename(), self::EXCLUDED, true)) {
                    continue;
                }
                if ($entry->isLink()) { $this->fail($diskName, $path, 'storage_link_not_allowed'); }
                if ($entry->isDir()) { yield from $this->walk($diskName, $root, $path); }
                elseif ($entry->isFile()) {
                    if (!$entry->isReadable()) { $this->fail($diskName, $path, 'storage_file_unreadable'); }
                    yield $path;
                } else { $this->fail($diskName, $path, 'storage_entry_not_supported'); }
            }
        } catch (OperationException $exception) {
            throw $exception;
        } catch (\UnexpectedValueException $exception) {
            $this->fail($diskName, $relative, 'storage_directory_unreadable');
        }
    }

    private function fail(string $diskName, string $path, string $code): never
    {
        $path = $path === '' ? '.' : $path;
        $detail = match ($code) {
            'storage_link_not_allowed' => 'Hay un enlace simbólico que no se incluye en el seeder.',
            'storage_file_unreadable' => 'El worker no puede leer el archivo.',
            'storage_entry_not_supported' => 'La entrada no es un archivo ni una carpeta admitida.',
            default => 'El worker no puede listar la carpeta. Revisa su existencia y permisos.',
        };
        throw new OperationException($code, 'Disco '.$diskName.' · Ruta '.$path.': '.$detail, 'files');
    }
}
