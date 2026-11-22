param([string]$Config = (Join-Path $PSScriptRoot 'configuracion.ini'))
$ErrorActionPreference = 'Stop'
$definitions = [ordered]@{
    maintenance_contracts = @{ table = 'D'; name = 'Contratos' }
    contract_equipment_sources = @{ table = 'DB'; name = 'Equipos_Asociados_a_Contrato' }
}
& (Join-Path $PSScriptRoot 'scripts/PrepareMappedPackage.ps1') -DataRoot $PSScriptRoot -Config $Config `
    -Inbox 'contract-inbox' -Profile 'contratos' -Definitions $definitions -Button 'Cargar contratos y equipos'
