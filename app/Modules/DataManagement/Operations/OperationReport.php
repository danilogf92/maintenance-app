<?php

namespace App\Modules\DataManagement\Operations;

use App\Modules\DataManagement\Models\DataOperation;
use Illuminate\Support\Facades\Storage;

class OperationReport
{
    public function directory(DataOperation $run): string { return 'data-management/operations/'.$run->id; }

    public function payload(DataOperation $run): array
    {
        $totals = array_fill_keys(['read', 'created', 'updated', 'existing', 'conflict', 'rejected', 'pending', 'deleted'], 0);
        foreach ($run->summary ?? [] as $counts) {
            foreach ($totals as $key => $_) { $totals[$key] += (int) ($counts[$key] ?? 0); }
        }
        $next = match (true) {
            $run->status === 'failed' && ($run->context['batch']['snapshot_ready'] ?? false) && !($run->context['batch']['complete'] ?? false) => 'Revisa la incidencia y pulsa Continuar importación para retomar desde el último lote guardado. Si corregiste el JSON de origen, inicia una importación nueva.',
            $run->status === 'failed' && ($run->context['seed_mode'] ?? '') === 'direct' => 'La creación de datos de ejemplo no terminó. Revisa los errores y el resumen antes de repetir.',
            $run->status === 'failed' && $run->operation === 'seed' => 'Revisa el disco y la ruta indicados en los errores. Si aparece un problema de lectura, revisa permisos del worker. Generar el seeder no carga ni borra datos de negocio.',
            $run->status === 'failed' => 'Revisa los errores. Si se aplicaron etapas anteriores, sus cantidades permanecen en este resumen. Corrige el origen y repite la operación.',
            $run->operation === 'erase' => 'Base vaciada. Puedes importar de nuevo desde la carpeta o usar el seeder generado previamente.',
            $run->operation === 'seed_apply' => 'Seeder aplicado. Revisa los datos y adjuntos restaurados antes de continuar con la operación.',
            $run->operation === 'seed' && ($run->context['seed_mode'] ?? '') === 'direct' => 'Datos de ejemplo disponibles en los módulos. Revisa los creados y existentes; repetir Seed no duplica ni sobrescribe las fichas.',
            $run->operation === 'seed' => 'Descarga el seeder. Incluye datos cifrados y necesita la misma APP_KEY; no incluye esa clave.',
            count($run->issues ?? []) > 0 => 'Revisa las fuentes pendientes y los registros rechazados o en conflicto. Corrige las referencias antes de repetir la importación.',
            default => 'Revisa las entidades cargadas y confirma las coberturas contractuales que lo requieran.',
        };

        return ['run_id' => $run->id, 'operation' => $run->operation, 'status' => $run->status, 'version' => $run->version,
            'actor' => $run->context['actor'] ?? null, 'source' => $run->context['source'] ?? null,
            'protected_account' => $run->context['protected_account'] ?? null,
            'started_at' => $run->started_at?->toIso8601String(), 'finished_at' => $run->finished_at?->toIso8601String(),
            'duration_seconds' => $run->started_at && $run->finished_at ? (int) $run->started_at->diffInSeconds($run->finished_at) : null,
            'progress' => $run->context['batch'] ?? null, 'totals' => $totals, 'entities' => $run->summary, 'labels' => $run->context['entity_labels'] ?? [], 'issues' => $run->issues,
            'files' => $run->context['files'] ?? [], 'relations' => $run->context['relations'] ?? [],
            'database_modified' => ($run->context['staged_records_created'] ?? 0) > 0 || $totals['created'] + $totals['updated'] + $totals['deleted'] > 0
                || array_sum(array_intersect_key($run->context['relations'] ?? [], array_flip(['linked', 'equipment_linked', 'services_linked', 'tickets_linked', 'ticket_links_created', 'service_links_created']))) > 0,
            'next_action' => $next];
    }

    public function markdown(array $data): string
    {
        $safe = fn ($value) => str_replace(["\r", "\n", '|', '`'], [' ', ' ', '/', "'"], htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'));
        $text = '# Resultado de operación'."\n\n";
        foreach (['run_id', 'operation', 'status', 'version', 'actor', 'protected_account', 'source', 'started_at', 'finished_at', 'duration_seconds'] as $key) {
            $text .= '- **'.$key.':** '.$safe($data[$key] ?? 'No disponible')."\n";
        }
        $text .= "\n## Registros\n\n| Entidad | Leídos | Creados | Actualizados | Existentes | Conflictos | Rechazados | Pendientes | Borrados |\n| --- | --- | --- | --- | --- | --- | --- | --- | --- |\n";
        foreach ($data['entities'] as $entity => $counts) {
            $text .= '| '.$safe($entity).' | '.implode(' | ', array_map(fn ($key) => (int) ($counts[$key] ?? 0), array_keys($data['totals'])))." |\n";
        }
        $text .= "\n## Archivos y relaciones\n\n";
        foreach (['files', 'relations'] as $group) { foreach ($data[$group] ?? [] as $key => $value) { if (is_scalar($value)) { $text .= '- '.$safe($group.'.'.$key).': '.$safe($value)."\n"; } } }
        $text .= "\n## Observaciones\n\n";
        foreach ($data['issues'] as $issue) {
            $text .= '- '.$safe(($issue['entity'] ?? 'Operación').' · '.($issue['source_id'] ?? '').' · '.$issue['code'].': '.$issue['message'])."\n";
        }
        return $text."\n## Siguiente acción\n\n".$data['next_action']."\n";
    }

    public function write(DataOperation $run): void
    {
        $payload = $this->payload($run); $disk = Storage::disk('local'); $directory = $this->directory($run);
        foreach (['status.json' => $payload, 'errors.json' => ['issues' => $run->issues],
            'ack.json' => ['run_id' => $run->id, 'finished' => $run->finished_at !== null, 'database_modified' => $payload['database_modified'], 'totals' => $payload['totals']]] as $name => $value) {
            if (!$disk->put($directory.'/'.$name, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR))) {
                throw new \RuntimeException('No se pudo guardar el resultado de la operación.');
            }
        }
        $disk->put($directory.'/resumen.md', $this->markdown($payload));
    }

    public function zip(DataOperation $run): string
    {
        $this->write($run); $disk = Storage::disk('local'); $directory = $this->directory($run); $path = $disk->path($directory.'/resultado.zip');
        $zip = new \ZipArchive;
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) { throw new \RuntimeException('No se pudo crear el ZIP.'); }
        try { foreach (['status.json', 'errors.json', 'ack.json', 'resumen.md'] as $name) { $zip->addFile($disk->path($directory.'/'.$name), $name); } }
        finally { $zip->close(); }
        return $path;
    }
}
