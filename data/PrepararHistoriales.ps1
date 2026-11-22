param([string]$Config = (Join-Path $PSScriptRoot 'configuracion.ini'))
$ErrorActionPreference = 'Stop'
$definitions = [ordered]@{
    equipment_institution_histories = @{ table = 'QC'; name = 'Centro_Asociado' }
    equipment_client_histories = @{ table = 'RC'; name = 'Clientes_Asociados' }
}
& (Join-Path $PSScriptRoot 'scripts/PrepareMappedPackage.ps1') -DataRoot $PSScriptRoot -Config $Config `
    -Inbox 'history-inbox' -Profile 'historiales' -Definitions $definitions -Button 'Cargar historiales y vincular equipos'
