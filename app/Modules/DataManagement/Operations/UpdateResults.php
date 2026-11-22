<?php

namespace App\Modules\DataManagement\Operations;

use Illuminate\Support\Facades\Storage;

class UpdateResults
{
    public function all(): array
    {
        $root = realpath(base_path('.maintenance-updates/results')); $rows = [];
        if (!$root) { return []; }
        foreach (glob($root.'/*/result.json') ?: [] as $path) {
            if (is_link($path) || !str_starts_with((string) realpath($path), $root.DIRECTORY_SEPARATOR) || filesize($path) > 1024 * 1024) { continue; }
            $row = json_decode(file_get_contents($path), true);
            if (!is_array($row) || !preg_match('/^[a-f0-9]{32}$/D', $row['id'] ?? '') || basename(dirname($path)) !== $row['id']) { continue; }
            if (!in_array($row['status'] ?? '', ['processing', 'completed', 'completed_with_observations', 'failed'], true)) { continue; }
            $rows[] = array_intersect_key($row, array_flip(['id', 'status', 'from_version', 'to_version', 'started_at', 'finished_at', 'duration_seconds', 'phase', 'changes', 'steps', 'warnings', 'next_action']));
        }
        usort($rows, fn ($a, $b) => strcmp($b['started_at'] ?? '', $a['started_at'] ?? ''));
        return $rows;
    }

    public function zip(string $id): string
    {
        $row = collect($this->all())->firstWhere('id', $id); abort_unless($row, 404);
        $disk = Storage::disk('local'); $directory = 'data-management/update-results'; $disk->makeDirectory($directory);
        $path = $disk->path($directory.'/'.$id.'.zip'); $zip = new \ZipArchive;
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) { throw new \RuntimeException('No se pudo descargar la actualización.'); }
        $safe = fn ($value) => str_replace(["\r", "\n", '`'], [' ', ' ', "'"], htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'));
        $markdown = "# Resultado de actualización\n\n";
        foreach (['id', 'status', 'from_version', 'to_version', 'started_at', 'finished_at', 'duration_seconds', 'phase', 'next_action'] as $key) {
            $markdown .= '- **'.$key.':** '.$safe($row[$key] ?? 'No disponible')."\n";
        }
        $markdown .= "\n## Comprobaciones\n\n";
        foreach ($row['steps'] ?? [] as $step) { $markdown .= '- '.$safe($step['label'] ?? '').': '.$safe($step['status'] ?? '')."\n"; }
        try {
            $zip->addFromString('status.json', json_encode($row, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            $zip->addFromString('errors.json', json_encode(['failed_steps' => array_values(array_filter($row['steps'] ?? [], fn ($step) => ($step['status'] ?? '') === 'failed')),
                'warnings' => $row['warnings'] ?? []], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            $zip->addFromString('resumen.md', $markdown);
        } finally { $zip->close(); }
        return $path;
    }
}
