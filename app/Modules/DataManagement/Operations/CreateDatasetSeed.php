<?php

namespace App\Modules\DataManagement\Operations;

use App\Modules\DataManagement\Models\DataOperation;
use Illuminate\Support\Facades\{Crypt, DB, Storage};

class CreateDatasetSeed
{
    public function execute(DataOperation $run): void
    {
        $tables = app(DatasetTables::class); $rows = []; $summary = [];
        DB::transaction(function () use ($tables, &$rows, &$summary) {
            foreach ($tables->ordered() as $table) {
                $rows[$table] = $table === 'report_generations' ? [] : DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
                if ($table === 'users') { foreach ($rows[$table] as &$user) { $user['remember_token'] = null; } unset($user); }
                $summary[$table] = ['read' => count($rows[$table])];
            }
        });
        $run->update(['summary' => $summary, 'step' => 'Preparando archivos del seeder']);
        $disk = Storage::disk('local'); $directory = app(OperationReport::class)->directory($run);
        $disk->makeDirectory($directory);
        $payload = ['format' => 1, 'version' => $run->version, 'schema' => $tables->fingerprint(),
            'protected_user_id' => $run->protected_user_id, 'protected_email' => $run->context['protected_account'], 'tables' => $rows];
        $payload['files'] = [];
        foreach (['local', 'public'] as $name) {

            $run->update(['step' => 'Revisando archivos del disco '.$name]);
            foreach (app(DatasetFiles::class)->files($name) as $file) {
                $path = Storage::disk($name)->path($file);
                if (is_link($path)) { throw new \RuntimeException('No se incluyen enlaces a archivos externos.'); }
                $hash = hash_file('sha256', $path);
                if ($hash === false) { throw new OperationException('storage_file_unreadable', 'No se pudo leer el archivo del disco '.$name.' · Ruta '.$file, 'files'); }
                $payload['files'][] = ['disk' => $name, 'path' => $file, 'sha256' => $hash];
            }
        }
        $payload['authorization'] = app(DatasetTables::class)->authorizationFingerprint();
        $encrypted = Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR));
        $disk->put($directory.'/dataset.enc', $encrypted);
        $path = $disk->path($directory.'/seed.zip'); $zip = new \ZipArchive;
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) { throw new \RuntimeException('No se pudo crear el seeder.'); }
        $files = 0;
        try {
            $zip->addFile($disk->path($directory.'/dataset.enc'), 'database/seeders/data/dataset.enc');
            $zip->addFromString('database/seeders/GeneratedDatasetSeeder.php', $this->seeder());
            $zip->addFromString('README.md', $this->instructions($run));
            $zip->addFromString('AplicarSeed.cmd', "@echo off\r\npowershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File \"%~dp0AplicarSeed.ps1\" -ProjectPath \"%~1\"\r\nexit /b %errorlevel%\r\n");
            $zip->addFromString('AplicarSeed.ps1', $this->installer());
            foreach (glob(database_path('migrations/*.php')) ?: [] as $migration) { $zip->addFile($migration, 'database/migrations/'.basename($migration)); }
            foreach ($payload['files'] as $file) {
                $zip->addFile(Storage::disk($file['disk'])->path($file['path']), 'database/seeders/data/files/'.$file['disk'].'/'.$file['path']); $files++;
            }
        } finally { $zip->close(); }
        $disk->delete($directory.'/dataset.enc');
        $context = $run->context; $context['files'] = ['included' => $files];
        $run->update(compact('summary', 'context'));
    }

    private function seeder(): string
    {
        return <<<'PHP'
<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
class GeneratedDatasetSeeder extends Seeder
{
    public function run(): void
    {
        app(\App\Modules\DataManagement\Operations\ApplyDatasetSeed::class)
            ->execute(__DIR__.'/data/dataset.enc', __DIR__.'/data/files');
    }
}
PHP;
    }

    private function instructions(DataOperation $run): string
    {
        return "# Seeder de datos reales\n\nVersión: ".$run->version."\nEjecución: ".$run->id.
            "\n\nEste paquete contiene datos reales cifrados y archivos privados. No subirlo a Git. No incluye APP_KEY. Necesita la misma clave y el mismo esquema del proyecto que lo generó.\n\n".
            "Generarlo no borra ni repuebla la base. Para aplicarlo en esta instalación: conserva el código de Maintenance APP, vacía primero los datos desde Admin y descomprime este ZIP en la raíz. La cuenta SuperAdmin protegida debe conservar su mismo ID/correo. Después ejecuta:\n\n".
            "```cmd\nAplicarSeed.cmd \"RUTA_DEL_PROYECTO\"\n```\n\n".
            "El comando copia el seeder y ejecuta su validación y carga, incluidos adjuntos. Comprueba esquema, clave y cuenta protegida y rechaza una base con datos de negocio. Las definiciones de roles/permisos deben mantenerse como en la instalación original. Las migraciones incluidas documentan la arquitectura; no sustituyen el resto del proyecto. Los registros están cifrados; los adjuntos del ZIP son privados y no están cifrados individualmente.\n";
    }

    private function installer(): string
    {
        return <<<'PS'
param([Parameter(Mandatory=$true)][string]$ProjectPath)
$ErrorActionPreference = 'Stop'
try {
    if (-not (Test-Path -LiteralPath (Join-Path $ProjectPath 'artisan'))) { throw 'Indica la carpeta del proyecto instalado.' }
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'database/seeders/GeneratedDatasetSeeder.php') -Destination (Join-Path $ProjectPath 'database/seeders/GeneratedDatasetSeeder.php') -Force
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'database/seeders/data') -Destination (Join-Path $ProjectPath 'database/seeders') -Recurse -Force
    Set-Location $ProjectPath
    & docker compose exec -T app php artisan db:seed --class=GeneratedDatasetSeeder --force
    if ($LASTEXITCODE -ne 0) { throw 'No se aplico el seeder. Revisa el resultado antes de repetir.' }
    exit 0
} catch { Write-Host $_.Exception.Message; exit 1 }
PS;
    }
}
