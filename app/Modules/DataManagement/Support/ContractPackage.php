<?php

namespace App\Modules\DataManagement\Support;

class ContractPackage extends CatalogPackage
{
    protected function inbox(): string { return 'data-management/contract-inbox'; }
    protected function prepareCommand(): string { return 'PrepararContratos.cmd'; }
    protected function definitions(): array
    {
        return ['maintenance_contracts' => 'D', 'contract_equipment_sources' => 'DB'];
    }
}
