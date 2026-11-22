<?php

namespace App\Modules\DataManagement\Operations;

use App\Models\User;
use App\Modules\DataManagement\Models\{DataOperation, DataImportRun};
use Illuminate\Support\Facades\{DB, Storage};

class EraseDataset
{
    public function execute(DataOperation $run): void
    {
        if (DB::table('report_generations')->whereIn('status', ['queued', 'processing'])->exists()) {
            throw new \RuntimeException('Espera a que terminen las generaciones PDF antes de borrar.');
        }
        $summary = DB::transaction(function () use ($run) {
            $user = User::lockForUpdate()->findOrFail($run->protected_user_id);
            if (!$user->is_active || !$user->hasRole('SuperAdmin')) { throw new \RuntimeException('La cuenta protegida ya no es SuperAdmin activo.'); }
            DataImportRun::where('requested_by', '!=', $user->id)->update(['requested_by' => null]);
            DataOperation::where('requested_by', '!=', $user->id)->update(['requested_by' => null]);
            $summary = [];
            foreach (array_reverse(app(DatasetTables::class)->ordered()) as $table) {
                $query = DB::table($table);
                if ($table === 'users') { $query->where('id', '!=', $user->id); }
                if ($table === 'google_accounts') { $query->where('user_id', '!=', $user->id); }
                if ($table === 'institutions') { $query->where('id', '!=', $user->institution_id); }
                if (in_array($table, ['model_has_roles', 'model_has_permissions'], true)) {
                    $query->where(fn ($q) => $q->where('model_type', '!=', $user->getMorphClass())->orWhere('model_id', '!=', $user->id));
                }
                $summary[$table] = ['deleted' => $query->delete()];
            }
            DB::table('password_reset_tokens')->delete();
            DB::table('sessions')->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $user->id))->delete();
            return $summary;
        });
        $run->update(['summary' => $summary, 'step' => 'Retirando archivos de los datos borrados']);
        $context = $run->context; $deleted = 0; $issues = [];
        foreach (['local', 'public'] as $diskName) {
            $disk = Storage::disk($diskName);
            foreach ($disk->directories() as $directory) {
                if ($diskName === 'local' && in_array($directory, ['data-management', 'livewire-tmp'], true)) { continue; }
                $files = count($disk->allFiles($directory));
                if ($disk->deleteDirectory($directory)) { $deleted += $files; }
                else { $issues[] = ['severity' => 'warning', 'entity' => 'files', 'code' => 'file_cleanup_failed', 'message' => 'La base se vació, pero faltan archivos por retirar. Revisa permisos del almacenamiento.']; }
            }
            foreach ($disk->files() as $file) {
                if ($disk->delete($file)) { $deleted++; }
                else { $issues[] = ['severity' => 'warning', 'entity' => 'files', 'code' => 'file_cleanup_failed', 'message' => 'Un archivo raíz no se pudo retirar. Revisa permisos del almacenamiento.']; }
            }
        }
        $context['files'] = ['deleted' => $deleted];
        $run->update(compact('context', 'issues'));
    }
}
