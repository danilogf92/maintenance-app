<?php

namespace App\Modules\DataManagement\Jobs;

use App\Models\User;
use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\Operations\{ImportSource, EraseDataset, SeedDataset, OperationReport};
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\{Cache, Log, Storage};

class RunDataOperation implements ShouldQueue
{
    use Queueable;
    public int $tries = 1;
    public int $timeout = 900;

    public function __construct(public string $runId) { $this->onConnection('database')->onQueue('data-imports'); }

    public function handle(): void
    {
        $run = DataOperation::findOrFail($this->runId);
        if ($run->finished_at) { return; }
        $user = User::find($run->requested_by);
        $protected = User::find($run->protected_user_id);
        if (!$user || !$user->is_active || !$user->hasRole('SuperAdmin')
            || !$protected || !$protected->is_active || !$protected->hasRole('SuperAdmin')
            || $protected->email !== ($run->context['protected_account'] ?? null)) {
            $this->failed(null); return;
        }
        $lock = Cache::lock('data-management-operation-running', 1000);
        if (!$lock->get()) { $this->failed(null); return; }
        try {
            if ($run->fresh()->started_at) { throw new \RuntimeException('No se repite una operación interrumpida sin revisar su resultado.'); }
            $run->update(['status' => 'processing', 'started_at' => now(), 'step' => 'Iniciando operación']);
            auth()->setUser($user);
            if ($run->operation === 'import') {
                app(\App\Modules\DataManagement\Batch\PrepareImport::class)->execute($run);
                return;
            }
            match ($run->operation) {
                'import' => app(ImportSource::class)->execute($run), 'erase' => app(EraseDataset::class)->execute($run),
                'seed' => app(SeedDataset::class)->execute($run), default => throw new \LogicException('Operación no admitida.'),
            };
            $run->refresh();
            $applied = array_sum(array_map(fn ($counts) => ($counts['created'] ?? 0) + ($counts['updated'] ?? 0) + ($counts['existing'] ?? 0), $run->summary));
            $hasErrors = collect($run->issues)->contains('severity', 'error');
            $status = $run->operation === 'import' && !$applied && $hasErrors ? 'failed' : ($run->issues ? 'completed_with_observations' : 'completed');
            $run->update(['status' => $status, 'step' => 'Finalizado', 'finished_at' => now()]);
            app(OperationReport::class)->write($run);
        } catch (\Throwable $exception) {
            $this->failed($exception);
        } finally {
            if ($run->operation !== 'import') { Storage::disk('local')->deleteDirectory(app(OperationReport::class)->directory($run).'/input'); }
            app(\App\Modules\DataManagement\Operations\OperationCache::class)->invalidate();
            $lock->release(); auth()->forgetUser();
        }
    }

    public function failed(?\Throwable $exception): void
    {
        $run = DataOperation::find($this->runId);
        if (!$run || $run->finished_at) { return; }
        $issues = $run->issues;
        $issues[] = ['severity' => 'error', 'code' => 'operation_failed', 'step' => $run->step,
            'exception_type' => $exception ? get_class($exception) : 'authorization',
            'message' => 'La operación se interrumpió. Revisa el origen, permisos, esquema y estado del worker antes de repetir.'];
        if ($exception instanceof \App\Modules\DataManagement\Operations\OperationException) {
            $issues[array_key_last($issues)] = ['severity' => 'error', 'code' => $exception->reason,
                'entity' => $exception->entity, 'step' => $run->step, 'message' => $exception->getMessage()];
        }
        $run->update(['status' => 'failed', 'issues' => $issues, 'finished_at' => now(), 'step' => 'Requiere revisión']);
        app(OperationReport::class)->write($run);
        Log::error('Data operation failed', [
            'run_id' => $this->runId, 'step' => $run->step,
            'exception_type' => $exception ? get_class($exception) : 'authorization',
            'exception' => $exception,
        ]);
    }
}
