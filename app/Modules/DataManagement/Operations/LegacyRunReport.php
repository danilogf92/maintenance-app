<?php

namespace App\Modules\DataManagement\Operations;

use App\Models\User;
use App\Modules\DataManagement\Models\{DataOperation, DataImportRun};

class LegacyRunReport
{
    public function payload(DataImportRun $legacy): array
    {
        $run = new DataOperation(['id' => $legacy->id, 'operation' => 'import', 'status' => $legacy->status,
            'version' => $legacy->context['version'] ?? 'No registrada', 'summary' => $legacy->summary ?? [], 'issues' => $legacy->issues ?? [],
            'context' => ($legacy->context ?? []) + ['actor' => User::find($legacy->requested_by)?->email,
                'source' => 'Paquete '.$legacy->package_id, 'relations' => [
                    'linked' => count(array_filter($legacy->link_results ?? [], fn ($row) => $row['status'] === 'linked')),
                    'pending' => count(array_filter($legacy->link_results ?? [], fn ($row) => in_array($row['status'], ['pending', 'conflict'], true)))]],
            'started_at' => $legacy->started_at, 'finished_at' => $legacy->finished_at]);
        return app(OperationReport::class)->payload($run);
    }
}
