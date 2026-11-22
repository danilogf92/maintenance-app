<?php

namespace App\Modules\Contracts\Models;

use App\Modules\Equipment\Models\Equipment;
use Illuminate\Database\Eloquent\Model;

class ContractEquipmentSource extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['payload'];

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array', 'issues' => 'array'];
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    public function contract()
    {
        return $this->belongsTo(MaintenanceContract::class, 'maintenance_contract_id');
    }
}
