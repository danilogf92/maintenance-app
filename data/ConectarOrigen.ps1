param([string]$Root = (Split-Path $PSScriptRoot -Parent))
$ErrorActionPreference = 'Stop'
. (Join-Path $Root 'data/scripts/Configuration.ps1')
$config = Join-Path $Root 'data/configuracion.ini'
$source = Join-Path $Root 'data/source'
if (Test-Path -LiteralPath $config) {
    $content = [IO.File]::ReadAllText($config, [Text.Encoding]::UTF8)
    if ($content -notmatch 'RUTA_COMPLETA|RUTA_ABSOLUTA|CAMBIA_ESTA_RUTA|hshshshh') {
        $source = Get-SourceConfiguration $config
    }
}
if (-not (Test-Path -LiteralPath $source)) { New-Item -ItemType Directory -Path $source -Force | Out-Null }
$sourcePath = [IO.Path]::GetFullPath($source).TrimEnd([char[]]@('/', '\'))
$storagePath = [IO.Path]::GetFullPath((Join-Path $Root 'storage/app')).TrimEnd([char[]]@('/', '\'))
if ($sourcePath -eq $storagePath -or $sourcePath.StartsWith($storagePath + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase) -or $storagePath.StartsWith($sourcePath + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase)) {
    throw 'El origen no puede coincidir ni solaparse con storage/app de esta instalacion. Conserva los datos de origen fuera del almacenamiento que se puede vaciar.'
}
$safeSource = $source.Replace('\', '/').Replace("'", "''")
$yaml = "services:`n  source:`n    volumes:`n      - type: bind`n        source: '$safeSource'`n        target: /mnt/maintenance-source`n        read_only: true`n"
$destination = Join-Path $Root 'docker/data-source.mount.yaml'
[IO.File]::WriteAllText($destination, $yaml, (New-Object Text.UTF8Encoding($false)))
$connection = ConvertTo-Json -InputObject ([ordered]@{ source = $source; connected_at = [DateTime]::UtcNow.ToString('o') })
[IO.File]::WriteAllText((Join-Path $Root 'data/source-connection.json'), $connection, (New-Object Text.UTF8Encoding($false)))
Write-Host 'Carpeta de origen conectada en modo de solo lectura para importar desde Admin.'
