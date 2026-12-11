<?php

namespace App\Modules\DataManagement\UI;

use App\Modules\DataManagement\Models\DataOperation;
use App\Modules\DataManagement\Operations\{OperationAccess, OperationReport, StartOperation, UpdateResults};
use Livewire\Attributes\Locked;

trait ManagesOperations
{
    #[Locked] public bool $eraseOpen = false;
    #[Locked] public ?int $eraseProtectedId = null;
    public string $confirmation = '';
    public string $protectedAccountId = '';

    public function saveProtectedAccount(): void
    {
        $this->validate(['protectedAccountId' => 'required|integer|min:1']);
        if (DataOperation::whereNull('finished_at')->exists()) { throw \Illuminate\Validation\ValidationException::withMessages(['protectedAccountId' => 'Espera a que termine la operación antes de cambiar la cuenta protegida.']); }
        app(\App\Modules\DataManagement\Operations\ProtectedAccount::class)->save((int) $this->protectedAccountId);
        $this->feedback = 'Cuenta protegida guardada. El borrado conservará esa identidad, aunque otro SuperAdmin lo solicite.';
    }

    public function startOperation(string $operation, bool $equipmentOnly = false, bool $activitiesOnly = false): void
    {
        $this->resetValidation(); $this->feedback = '';
        abort_unless(in_array($operation, ['import', 'seed'], true), 422);
        $run = app(StartOperation::class)->execute($operation, equipmentOnly: $equipmentOnly, activitiesOnly: $activitiesOnly);
        $this->feedback = 'Operación enviada a la cola. El resumen se actualizará automáticamente. Referencia: '.$run->id;
    }

    public function resumeOperation(string $id): void
    {
        abort_unless(\Illuminate\Support\Str::isUuid($id), 404);
        app(\App\Modules\DataManagement\Batch\ResumeImport::class)->execute($id);
        $this->feedback = 'Continuación enviada a la cola desde el último lote guardado.';
    }

    public function requestErase(): void
    {
        app(OperationAccess::class)->authorize(); $this->eraseProtectedId = app(\App\Modules\DataManagement\Operations\ProtectedAccount::class)->get()->id;
        $this->confirmation = ''; $this->eraseOpen = true;
    }

    public function confirmErase(): void
    {
        $this->resetValidation(); $run = app(StartOperation::class)->execute('erase', $this->confirmation, $this->eraseProtectedId);
        $this->eraseOpen = false; $this->confirmation = '';
        $this->feedback = 'Vaciado enviado a la cola. Se conservará tu cuenta SuperAdmin. Referencia: '.$run->id;
    }

    public function cancelErase(): void { $this->eraseOpen = false; $this->confirmation = ''; $this->resetValidation(); }

    public function downloadOperation(string $id)
    {
        app(OperationAccess::class)->authorize(); abort_unless(\Illuminate\Support\Str::isUuid($id), 404);
        return response()->download(app(OperationReport::class)->zip(DataOperation::findOrFail($id)), 'resultado-operacion-'.$id.'.zip');
    }

    public function downloadSeed(string $id)
    {
        app(OperationAccess::class)->authorize(); abort_unless(\Illuminate\Support\Str::isUuid($id), 404);
        $run = DataOperation::where('operation', 'seed')->whereNotNull('finished_at')->findOrFail($id);
        abort_if(($run->context['seed_mode'] ?? '') === 'direct', 404);
        $path = \Illuminate\Support\Facades\Storage::disk('local')->path(app(OperationReport::class)->directory($run).'/seed.zip');
        abort_unless(is_file($path), 404);
        return response()->download($path, 'seeder-datos-'.$id.'.zip');
    }

    public function downloadUpdate(string $id)
    {
        \App\Modules\DataManagement\Configuration\Permissions::authorize();
        return response()->download(app(UpdateResults::class)->zip($id), 'resultado-actualizacion-'.$id.'.zip');
    }
}
