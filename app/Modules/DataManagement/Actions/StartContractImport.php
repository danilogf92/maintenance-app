<?php

namespace App\Modules\DataManagement\Actions;

use App\Modules\Contracts\Configuration\Permissions;
use App\Modules\DataManagement\Jobs\ImportContractPackage;
use App\Modules\DataManagement\Models\DataImportRun;
use App\Modules\DataManagement\Support\{CatalogPackage, ContractPackage};

class StartContractImport extends StartEquipmentHistoryImport
{
    protected function reader(): CatalogPackage { return app(ContractPackage::class); }
    protected function operation(): string { return 'contracts'; }
    protected function prepareCommand(): string { return 'PrepararContratos.cmd'; }
    protected function dispatch(string $id): void { ImportContractPackage::dispatch($id)->afterCommit(); }

    public function execute(): DataImportRun
    {
        Permissions::authorize('manage');

        return parent::execute();
    }
}
