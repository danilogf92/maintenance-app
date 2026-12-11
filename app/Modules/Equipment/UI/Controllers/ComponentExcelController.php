<?php

namespace App\Modules\Equipment\UI\Controllers;

use App\Modules\Equipment\Exports\ComponentWorkbook;
use App\Modules\Equipment\Models\EquipmentComponent;
use App\Modules\Workflow\Queries\VisibleRecords;
use RuntimeException;

class ComponentExcelController
{
    public function __invoke(int $equipment, ComponentWorkbook $workbook)
    {
        $record = VisibleRecords::query('equipment')->findOrFail($equipment);
        $components = $record->components()->get()
            ->sortBy(fn (EquipmentComponent $component) => $component->source_id ?? 'local-'.$component->name, SORT_NATURAL);
        $path = tempnam(sys_get_temp_dir(), 'componentes-');
        if ($path === false) {
            throw new RuntimeException('No se pudo preparar la descarga de Excel.');
        }

        try {
            $workbook->write($path, $components);
            clearstatcache(true, $path);
            $code = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $record->code) ?: (string) $record->id;

            return response()->download($path, 'componentes-'.$code.'.xlsx', [
                'Content-Type' => ComponentWorkbook::MIME,
                'Cache-Control' => 'private, no-store',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            unlink($path);
            throw $exception;
        }
    }
}
