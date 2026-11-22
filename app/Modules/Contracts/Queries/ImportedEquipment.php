<?php

namespace App\Modules\Contracts\Queries;

use App\Modules\Contracts\Models\ContractEquipmentSource;
use App\Modules\Workflow\Queries\VisibleRecords;

class ImportedEquipment
{
    public function forContract(int $id)
    {
        $contract = ContractQuery::scoped()->findOrFail($id);
        $visible = VisibleRecords::query('equipment')->select('id');

        return ContractEquipmentSource::where('maintenance_contract_id', $contract->id)
            ->where(fn ($query) => $query->whereNull('equipment_id')->orWhereIn('equipment_id', $visible))
            ->with('equipment')->orderBy('id')->get();
    }
}
