<?php
namespace App\Modules\Equipment\Queries;
use App\Modules\Workflow\Queries\VisibleRecords;
class ReceivedEquipmentDetails
{
    public static function get(?int $id): array
    {
        if (!$id) { return []; }
        $equipment=VisibleRecords::query('equipment')->findOrFail($id); $source=$equipment->receivedSource;
        if (!$source) { return []; }
        return ['source' => $source->payload, 'equipment' => $equipment];
    }
}
