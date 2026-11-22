<?php

namespace App\Modules\DataManagement\Operations;

use App\Models\User;
use Illuminate\Support\Facades\{Crypt, DB, Storage};

class ApplyDatasetSeed
{
    public function execute(string $path, ?string $filesRoot = null): void
    {
        if (!app()->runningInConsole() || !is_file($path)) { throw new \RuntimeException('El seeder solo se aplica por consola.'); }
        $data = json_decode(Crypt::decryptString(file_get_contents($path)), true, 512, JSON_THROW_ON_ERROR);
        if (($data['format'] ?? null) !== 1 || ($data['schema'] ?? '') !== app(DatasetTables::class)->fingerprint()) {
            throw new \RuntimeException('El esquema del seeder no coincide con esta instalación.');
        }
        $owner = User::findOrFail($data['protected_user_id']);
        if (!$owner->is_active || !$owner->hasRole('SuperAdmin') || $owner->email !== $data['protected_email']) {
            throw new \RuntimeException('La cuenta protegida no coincide con la instalación original.');
        }
        if (app(ProtectedAccount::class)->get()->id !== $owner->id) { throw new \RuntimeException('La selección de cuenta protegida no coincide con el seeder.'); }
        $tables = app(DatasetTables::class)->ordered();
        if (array_keys($data['tables']) !== $tables) { throw new \RuntimeException('El seeder incluye entidades inesperadas.'); }
        if (($data['authorization'] ?? '') !== app(DatasetTables::class)->authorizationFingerprint()) {
            throw new \RuntimeException('Las definiciones de roles/permisos cambiaron. Revisa el seeder antes de aplicarlo.');
        }
        foreach ($data['files'] ?? [] as $file) {
            if (!in_array($file['disk'] ?? '', ['local', 'public'], true) || str_contains($file['path'] ?? '', '..')
                || str_starts_with($file['path'] ?? '', '/') || str_contains($file['path'] ?? '', '\\')) { throw new \RuntimeException('Ruta de archivo no permitida.'); }
            $root = $filesRoot ? realpath($filesRoot) : false;
            $source = $root ? realpath($root.'/'.$file['disk'].'/'.$file['path']) : false;
            if (!$source || !str_starts_with($source, $root.DIRECTORY_SEPARATOR) || !is_file($source)
                || hash_file('sha256', $source) !== $file['sha256']) { throw new \RuntimeException('Falta un adjunto del seeder o su integridad no coincide.'); }
        }
        if (\App\Modules\DataManagement\Models\DataOperation::whereNull('finished_at')->exists()
            || \App\Modules\DataManagement\Models\DataImportRun::whereIn('status', ['queued', 'processing'])->exists()) {
            throw new \RuntimeException('Hay una operacion en curso. Espera antes de aplicar el seeder.');
        }
        $run = \App\Modules\DataManagement\Models\DataOperation::create(['id' => (string) \Illuminate\Support\Str::uuid(),
            'operation' => 'seed_apply', 'status' => 'processing', 'requested_by' => $owner->id, 'protected_user_id' => $owner->id,
            'version' => trim(file_get_contents(base_path('VERSION'))), 'step' => 'Restaurando seeder', 'started_at' => now(),
            'summary' => [], 'issues' => [], 'context' => ['actor' => $owner->email, 'source' => 'Seeder de version '.$data['version']]]);
        try {
            $context = $run->context; $filesCopied = 0;
            $summary = DB::transaction(function () use ($data, $owner, $tables) {
                $summary = [];
                $configuration = ['report_template_versions', 'report_templates', 'brand_settings', 'ui_color_settings'];
                foreach ($tables as $table) {
                    if (in_array($table, [...$configuration, 'model_has_roles', 'model_has_permissions', 'users', 'institutions', 'google_accounts'], true)) { continue; }
                    if (DB::table($table)->exists()) { throw new \RuntimeException('Vacía primero los datos de negocio antes de aplicar el seeder.'); }
                }
                if (DB::table('users')->where('id', '!=', $owner->id)->exists()
                    || DB::table('institutions')->where('id', '!=', $owner->institution_id)->exists()) {
                    throw new \RuntimeException('La base contiene usuarios o instituciones ajenos al vaciado.');
                }
                if (DB::table('google_accounts')->where('user_id', '!=', $owner->id)->exists()) { throw new \RuntimeException('Existen cuentas vinculadas ajenas al vaciado.'); }
                $configurationDeletes = [];
                foreach ($configuration as $table) { $configurationDeletes[$table] = DB::table($table)->delete(); }
                foreach ($tables as $table) {
                    $created = 0;
                    foreach ($data['tables'][$table] as $row) {
                        if (($table === 'users' && $row['id'] === $owner->id)
                            || ($table === 'institutions' && $row['id'] === $owner->institution_id)
                            || ($table === 'google_accounts' && $row['user_id'] === $owner->id)) { continue; }
                        if (in_array($table, ['model_has_roles', 'model_has_permissions'], true)) {
                            $created += DB::table($table)->insertOrIgnore($row);
                        } else { DB::table($table)->insert($row); $created++; }
                    }
                    $summary[$table] = ['read' => count($data['tables'][$table]), 'created' => $created, 'deleted' => $configurationDeletes[$table] ?? 0];
                }
                return $summary;
            });
            $run->update(['summary' => $summary]);
            foreach ($data['files'] ?? [] as $file) {
                $stream = fopen($filesRoot.'/'.$file['disk'].'/'.$file['path'], 'rb');
                try { if (!Storage::disk($file['disk'])->put($file['path'], $stream)) { throw new \RuntimeException('La base se cargo, pero no se pudo copiar un adjunto. Revisa los archivos.'); } }
                finally { fclose($stream); }
                $filesCopied++;
            }
            $context['files'] = ['copied' => $filesCopied];
            $run->update(['context' => $context]);
            $run->update(['status' => 'completed', 'step' => 'Seeder aplicado', 'finished_at' => now()]);
            app(OperationReport::class)->write($run);
        } catch (\Throwable $exception) {
            $context = $run->context; $context['files'] = ['copied' => $filesCopied ?? 0]; $run->update(['context' => $context]);
            $run->update(['status' => 'failed', 'step' => 'Revisar aplicacion del seeder', 'finished_at' => now(),
                'issues' => [['severity' => 'error', 'code' => 'seed_restore_failed', 'message' => 'La restauracion no termino. Revisa esquema, datos y permisos de archivos; el resumen conserva las escrituras ya aplicadas.']]]);
            app(OperationReport::class)->write($run->fresh());
            throw $exception;
        } finally {
            app(OperationCache::class)->invalidate();
        }
    }
}
