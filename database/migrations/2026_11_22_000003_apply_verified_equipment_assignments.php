<?php

use App\Modules\Equipment\Import\ReceivedAssignment;
use App\Modules\Equipment\Models\ReceivedEquipment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        ReceivedEquipment::where('source_table', 'C')->eachById(function (ReceivedEquipment $source) {
            DB::transaction(function () use ($source) {
                $equipment = $source->equipment()->lockForUpdate()->first();
                if ($equipment) {
                    app(ReceivedAssignment::class)->apply($equipment, $source->payload ?? []);
                }
            });
        });
    }

    public function down(): void
    {
        // Keep confirmed equipment values, including any subsequent operator changes.
    }
};
