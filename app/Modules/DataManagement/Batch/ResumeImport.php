<?php

namespace App\Modules\DataManagement\Batch;

use App\Modules\DataManagement\Models\{DataOperation, DataImportRun};
use App\Modules\DataManagement\Operations\OperationAccess;
use App\Modules\DataManagement\Jobs\ProcessImportBatch;
use Illuminate\Support\Facades\{Cache, DB, Storage};
use Illuminate\Validation\ValidationException;

class ResumeImport
{
    public function execute(string $id): void
    {
        app(OperationAccess::class)->authorize();
        Cache::lock('data-management-start-catalog', 30)->block(3, function () use ($id) {
            DB::transaction(function () use ($id) {
                $run = DataOperation::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($run->operation !== 'import' || $run->status !== 'failed' || $run->version !== trim(file_get_contents(base_path('VERSION'))) || !($run->context['batch']['snapshot_ready'] ?? false)
                    || !Storage::disk('local')->exists('data-management/operations/'.$run->id.'/input/manifest.json')) {
                    throw ValidationException::withMessages(['operation' => 'Esta ejecución no tiene un punto de continuación disponible.']);
                }
                if (DataOperation::whereNull('finished_at')->whereKeyNot($id)->exists()
                    || DataImportRun::whereIn('status', ['queued','processing'])->exists()) {
                    throw ValidationException::withMessages(['operation' => 'Hay otra operación en curso.']);
                }
                if (DataOperation::whereKeyNot($run->id)->where('created_at', '>=', $run->created_at)
                    ->whereIn('operation', ['import','erase','seed_apply'])->exists()) {
                    throw ValidationException::withMessages(['operation' => 'Hay otra importación o vaciado posterior. Inicia una importación nueva para evitar continuar un estado antiguo.']);
                }
                $context = $run->context;
                $context['interruptions'][] = ['finished_at' => $run->finished_at?->toIso8601String(), 'resumed_at' => now()->toIso8601String()];
                $issues = array_map(function ($issue) {
                    if (($issue['code'] ?? '') === 'operation_failed') {
                        $issue['code'] = 'interruption_resumed'; $issue['severity'] = 'warning';
                        $issue['message'] = 'Se continuó desde el último lote guardado después de una interrupción.';
                    }
                    return $issue;
                }, $run->issues);
                $run->update(['context' => $context, 'issues' => $issues, 'finished_at' => null, 'status' => 'queued', 'step' => 'Esperando para continuar el lote pendiente']);
                ProcessImportBatch::dispatch($run->id, $context['batch']['sequence'])->beforeCommit();
            });
        });
    }
}
