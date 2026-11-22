<?php

namespace App\Modules\DataManagement\Jobs;

use App\Models\User;
use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\Batch\RunImportBatch;
use App\Modules\DataManagement\Operations\OperationCache;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\{Cache, DB, Storage};

class ProcessImportBatch implements ShouldQueue
{
    use Queueable;
    public int $tries = 1;
    public int $timeout = 900;

    public function __construct(public string $runId, public int $sequence)
    {
        $this->onConnection('database')->onQueue('data-imports');
    }

    public function handle(): void
    {
        $candidate = DataOperation::find($this->runId);
        if (!$candidate || $candidate->finished_at || ($candidate->context['batch']['sequence'] ?? -1) !== $this->sequence) { return; }
        $lock = Cache::lock('data-management-operation-running', 1000);
        if (!$lock->get()) { self::dispatch($this->runId, $this->sequence)->delay(15); return; }
        try {
            $run = DataOperation::findOrFail($this->runId);
            if ($run->finished_at || ($run->context['batch']['sequence'] ?? -1) !== $this->sequence) { return; }
            $user = User::find($run->requested_by); $owner = User::find($run->protected_user_id);
            if (!$user?->is_active || !$user->hasRole('SuperAdmin') || !$owner?->is_active || !$owner->hasRole('SuperAdmin')
                || $owner->email !== ($run->context['protected_account'] ?? null)) { throw new \RuntimeException('Se revocó la autorización de la operación.'); }
            auth()->setUser($user);
            $run->update(['status' => 'processing', 'step' => 'Procesando lote '.($this->sequence + 1)]);
            DB::transaction(function () use ($run) {
                $complete = app(RunImportBatch::class)->execute($run);
                if (!$complete) { self::dispatch($run->id, $run->context['batch']['sequence'])->beforeCommit(); }
            });
            $run->refresh();
            if ($run->finished_at && in_array($run->status, ['completed','completed_with_observations'], true)) {
                Storage::disk('local')->deleteDirectory('data-management/operations/'.$run->id.'/input');
            }
        } catch (\Throwable $exception) { $this->failed($exception); }
        finally { $lock->release(); auth()->forgetUser(); app(OperationCache::class)->invalidate(); }
    }

    public function failed(?\Throwable $exception): void
    {
        $run = DataOperation::find($this->runId);
        if (!$run || $run->finished_at || ($run->context['batch']['sequence'] ?? -1) !== $this->sequence) { return; }
        (new RunDataOperation($this->runId))->failed($exception);
    }
}
