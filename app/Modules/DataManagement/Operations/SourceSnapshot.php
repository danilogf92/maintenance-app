<?php

namespace App\Modules\DataManagement\Operations;

use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\Support\MappingStore;
use Illuminate\Support\Facades\Storage;

class SourceSnapshot
{
    public const ENTITIES = ['A' => 'clients', 'B' => 'institutions', 'N' => 'brands', 'O' => 'equipment_models',
        'C' => 'equipment', 'Q' => 'equipment_components', 'F' => 'tickets', 'K' => 'services', 'T' => 'field_engineers', 'GB' => 'maintenance_protocols',
        'HB' => 'maintenance_protocol_steps', 'QC' => 'equipment_institution_histories', 'RC' => 'equipment_client_histories',
        'D' => 'maintenance_contracts', 'DB' => 'contract_equipment_sources',
        'LB' => 'activities', 'OE' => 'service_components', 'WB' => 'service_recommendations', 'SC' => 'service_signatures', 'AD' => 'service_parts'];

    public function create(DataOperation $run, bool $copyAttachments = true, ?array $allowedCodes = null, ?array $activityIds = null): array
    {
        $root = realpath(config('data-management.source_root'));
        if (!$root) { throw new OperationException('source_unavailable', 'No se puede leer el origen configurado. Revisa el INI y reinicia la conexión con Iniciar.cmd.'); }
        $groups = []; $issues = []; $mappings = app(MappingStore::class)->read();
        foreach ($this->directories($root) as $directory) {
            $name = basename(dirname($directory));
            try { $rows = $this->rows($directory, $allowedCodes); }
            catch (\Throwable) {
                $issues[] = ['severity' => 'error', 'code' => 'source_invalid', 'entity' => $name, 'message' => 'No se pudo validar el JSON, sus identidades o duplicados. No se cargó esta fuente.'];
                continue;
            }
            if ($activityIds !== null) {
                $targets = array_fill_keys($activityIds, true);
                $rows = array_filter($rows, fn ($row) => isset($targets[(string) $row['ninox_id']]));
            }
            if (!$rows) { continue; }
            $code = (string) reset($rows)['ninox_table']; $entity = self::ENTITIES[$code] ?? null;
            if (isset($groups[$code])) { throw new OperationException('source_duplicate', 'Dos carpetas contienen la misma tabla de origen. Deja una sola exportación por tabla en la carpeta configurada.', $code); }
            $configured = app(MappingStore::class)->resolve($name, $mappings);
            if ($entity && $configured && $configured !== $entity) { throw new OperationException('mapping_conflict', 'La correspondencia de esta fuente contradice el adaptador. Revisa su destino en Opciones avanzadas.', $name); }
            $destination = Storage::disk('local')->path('data-management/operations/'.$run->id.'/input/'.$code);
            app('files')->ensureDirectoryExists($destination);
            $json = implode("\n", array_map(fn ($row) => json_encode($row, JSON_THROW_ON_ERROR), $rows))."\n";
            file_put_contents($destination.'/records.jsonl', $json);
            if ($copyAttachments && $entity) { $this->attachments($directory, $destination, $rows, $issues, $entity); }
            $groups[$code] = ['name' => $name, 'entity' => $entity, 'directory' => $destination, 'source_directory' => $directory, 'rows' => $rows,
                'sha256' => hash('sha256', $json)];
        }
        if ($activityIds === null && !$groups && !$issues && $allowedCodes !== ['K', 'LB', 'OE', 'WB', 'SC', 'AD']) { throw new OperationException('source_empty', 'No hay registros en carpetas DataSanitized accesibles. Revisa que dir apunte al origen correcto.'); }
        return compact('groups', 'issues');
    }

    private function directories(string $root): array
    {
        $result = []; $pending = [$root];
        while ($pending) {
            $current = array_pop($pending);
            if (strcasecmp(basename($current), 'DataSanitized') === 0) { $result[] = $current; continue; }
            foreach (new \FilesystemIterator($current, \FilesystemIterator::SKIP_DOTS) as $entry) {
                if (!in_array(strtolower($entry->getFilename()), ['datafull','datasanitizedbasic','.git','vendor','node_modules','_adjuntos','resultado'], true) && !$entry->isLink() && $entry->isDir()) { $pending[] = $entry->getPathname(); }
            }
            if (count($pending) + count($result) > 10000) { throw new \RuntimeException('El origen contiene demasiadas carpetas para validar.'); }
        }
        sort($result); return $result;
    }

    private function rows(string $directory, ?array $allowedCodes): array
    {
        $paths = [];
        foreach (['export/records.jsonl', 'records.jsonl', 'export/records.json', 'records.json'] as $candidate) {
            if (is_file($directory.'/'.$candidate)) { $paths = [$directory.'/'.$candidate]; break; }
        }
        if (!$paths) { $paths = glob($directory.'/records/*.json') ?: []; sort($paths); }
        $rows = []; $table = null;
        foreach ($paths as $path) {
            if (is_link($path) || !str_starts_with((string) realpath($path), $directory.DIRECTORY_SEPARATOR)
                || filesize($path) > 50 * 1024 * 1024) { throw new \RuntimeException('Origen no admitido.'); }
            if (str_ends_with($path, '.jsonl')) {
                $input = new \SplFileObject($path);
                foreach ($input as $line) {
                    if (trim($line) === '') { continue; }
                    $row = json_decode($line, true, 64, JSON_THROW_ON_ERROR);
                    if ($this->excluded($row, $table, $allowedCodes)) { return []; }
                    $this->add($rows, $table, $row);
                }
            } else {
                $input = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
                foreach (array_is_list($input) ? $input : [$input] as $row) {
                    if ($this->excluded($row, $table, $allowedCodes)) { return []; }
                    $this->add($rows, $table, $row);
                }
            }
        }
        return $rows;
    }

    private function excluded(mixed $row, ?string $table, ?array $allowedCodes): bool
    {
        return $allowedCodes !== null && $table === null && is_array($row)
            && is_string($row['ninox_table'] ?? null) && !in_array($row['ninox_table'], $allowedCodes, true);
    }

    private function add(array &$rows, ?string &$table, mixed $row): void
    {
        if (!is_array($row) || !preg_match('/^[A-Z]{1,8}$/D', $row['ninox_table'] ?? '')
            || !preg_match('/^[1-9][0-9]{0,19}$/D', (string) ($row['ninox_id'] ?? ''))) { throw new \RuntimeException('Identidad inválida.'); }
        $table ??= $row['ninox_table']; $id = (string) $row['ninox_id'];
        if ($row['ninox_table'] !== $table || isset($rows[$id]) || count($rows) >= 50000) { throw new \RuntimeException('Tabla o identidad duplicada.'); }
        $rows[$id] = $row;
    }

    private function attachments(string $root, string $target, array $rows, array &$issues, string $entity): void
    {
        $walk = function (array $value, string $id) use (&$walk, $root, $target, &$issues, $entity) {
            if (isset($value['path'], $value['sha256']) && is_string($value['path']) && is_string($value['sha256'])) {
                $relative = $value['path']; $file = realpath($root.'/'.$relative);
                if (!preg_match('~^files/(?:[^/\\\\]+/)+[^/\\\\]+$~D', $relative) || str_contains($relative, '..')
                    || !preg_match('/^[a-f0-9]{64}$/D', $value['sha256'])) { throw new \RuntimeException('Referencia de archivo inválida.'); }
                if (!$file || !str_starts_with($file, $root.DIRECTORY_SEPARATOR) || !is_file($file)
                    || filesize($file) > 100 * 1024 * 1024 || hash_file('sha256', $file) !== $value['sha256']) {
                    $issues[] = ['severity' => 'warning', 'code' => 'file_missing_or_invalid', 'entity' => $entity, 'source_id' => $id,
                        'message' => 'Archivo ausente o con integridad incorrecta: '.basename($relative)]; return;
                }
                $destination = $target.'/'.$relative; app('files')->ensureDirectoryExists(dirname($destination));
                if (!copy($file, $destination) || hash_file('sha256', $destination) !== $value['sha256']) { throw new \RuntimeException('El archivo cambió durante la lectura.'); }
            }
            foreach ($value as $child) { if (is_array($child)) { $walk($child, $id); } }
        };
        foreach ($rows as $row) { $walk($row, (string) $row['ninox_id']); }
    }
}
