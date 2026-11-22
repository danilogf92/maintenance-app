<?php

namespace App\Modules\DataManagement\Jobs;

use App\Models\User;
use App\Modules\DataManagement\Actions\CatalogImportDiagnostics;
use App\Modules\DataManagement\Configuration\ContractIssues;
use App\Modules\DataManagement\Import\{ContractRecord, ContractEquipmentRecord};
use App\Modules\DataManagement\Models\DataImportRun;
use App\Modules\DataManagement\Support\ContractPackage;
use Filament\Facades\Filament;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class ImportContractPackage implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 210;

    public function __construct(public string $runId)
    {
        $this->onConnection('database')->onQueue('data-imports');
    }

    public function handle(ContractPackage $reader, ContractRecord $contracts, ContractEquipmentRecord $equipment): void
    {
        $run = DataImportRun::findOrFail($this->runId);
        if ($run->finished_at) { return; }
        $actor = User::find($run->requested_by);
        $permissions = ['data_management.manage', 'workflow.access', 'contracts.manage', 'maintenance_plans.view', 'equipment.view'];
        if (! $actor || ! $actor->is_active || ! $actor->canAccessPanel(Filament::getPanel('admin'))
            || collect($permissions)->contains(fn ($permission) => ! $actor->can($permission))) {
            $this->failed(null);
            return;
        }
        $run->update(['status' => 'processing', 'started_at' => now()]);
        try {
            $snapshot = $reader->rows($reader->read('data-management/imports/'.$run->id));
            DB::transaction(function () use ($snapshot, $contracts, $equipment, $run) {
                $locked = DataImportRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
                if ($locked->finished_at) { return; }
                $summary = []; $issues = []; $conflictingContracts = [];
                foreach ($snapshot as $entity => $rows) {
                    $counts = ['read' => count($rows), 'created' => 0, 'updated' => 0, 'existing' => 0, 'conflict' => 0, 'rejected' => 0];
                    foreach ($rows as $source) {
                        $result = $entity === 'maintenance_contracts' ? $contracts->execute($source, $run->requested_by)
                            : $equipment->execute($source, $conflictingContracts);
                        $counts[$result['status']]++;
                        if ($entity === 'maintenance_contracts' && in_array($result['status'], ['conflict', 'rejected'], true)) {
                            $conflictingContracts[] = (string) $source['ninox_id'];
                        }
                        foreach ($result['issues'] as $code) {
                            if (is_array($code)) {
                                $issues[] = $code + ['entity' => $entity, 'source_id' => (string) $source['ninox_id']];
                                continue;
                            }
                            $issues[] = ['severity' => in_array($code, ['source_conflict', 'contract_number_conflict', 'contract_identity_invalid',
                                'contract_source_conflict', 'contract_equipment_client_conflict'], true) ? 'error' : 'warning',
                                'code' => $code, 'entity' => $entity, 'source_id' => (string) $source['ninox_id'], 'message' => ContractIssues::message($code)];
                        }
                    }
                    $summary[$entity] = $counts;
                }
                $locked->update(['summary' => $summary, 'issues' => $issues, 'finished_at' => now(),
                    'status' => $issues ? 'completed_with_observations' : 'completed']);
            });
            app(CatalogImportDiagnostics::class)->writeResult($run->fresh());
        } catch (\Throwable $exception) {
            $this->failed($exception);
            throw $exception;
        }
    }

    public function failed(?\Throwable $exception): void
    {
        (new ImportCatalogPackage($this->runId))->failed($exception);
    }
}
