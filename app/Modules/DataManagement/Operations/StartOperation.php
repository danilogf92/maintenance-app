<?php

namespace App\Modules\DataManagement\Operations;

use App\Modules\DataManagement\Jobs\RunDataOperation;
use App\Modules\DataManagement\Models\{DataOperation, DataImportRun};
use Illuminate\Support\Facades\{Cache, DB};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StartOperation
{
    public function execute(string $operation, string $confirmation = '', ?int $expectedProtectedId = null, bool $equipmentOnly = false, bool $activitiesOnly = false, ?int $activityServiceId = null): DataOperation
    {
        $user = app(OperationAccess::class)->authorize();
        $protected = app(ProtectedAccount::class)->get();
        if ($operation === 'erase' && $expectedProtectedId !== null && $protected->id !== $expectedProtectedId) {
            throw ValidationException::withMessages(['confirmation' => 'La cuenta protegida cambió. Abre otra vez la confirmación antes de borrar.']);
        }
        abort_unless(in_array($operation, ['import', 'erase', 'seed'], true), 422);
        if ($operation === 'erase' && $confirmation !== 'BORRAR DATOS') {
            throw ValidationException::withMessages(['confirmation' => 'Escribe BORRAR DATOS para confirmar el vaciado.']);
        }

        return Cache::lock('data-management-start-catalog', 30)->block(3, function () use ($operation, $user, $protected, $equipmentOnly, $activitiesOnly, $activityServiceId) {
            if (DataOperation::whereNull('finished_at')->exists() || DataImportRun::whereIn('status', ['queued', 'processing'])->exists()) {
                throw ValidationException::withMessages(['operation' => 'Hay una operación pendiente. Espera su resultado.']);
            }
            if ($operation === 'import' && !is_dir(config('data-management.source_root'))) {
                throw ValidationException::withMessages(['operation' => 'No se puede leer el origen. Revisa data/configuracion.ini y ejecuta Iniciar.cmd para conectar la carpeta.']);
            }
            app(ProtectedAccount::class)->save($protected->id);
            return DB::transaction(function () use ($operation, $user, $protected, $equipmentOnly, $activitiesOnly, $activityServiceId) {
                $run = DataOperation::create(['id' => (string) Str::uuid(), 'operation' => $operation, 'status' => 'queued',
                    'requested_by' => $user->id, 'protected_user_id' => $protected->id,
                    'version' => trim(file_get_contents(base_path('VERSION'))), 'summary' => [], 'issues' => [],
                    'context' => ['actor' => $user->email, 'protected_account' => $protected->email, 'equipment_only' => $operation === 'import' && $equipmentOnly && !$activitiesOnly,
                        'activities_only' => $operation === 'import' && $activitiesOnly, 'activity_service_id' => $activityServiceId]]);
                RunDataOperation::dispatch($run->id)->afterCommit();
                return $run;
            });
        });
    }
}
