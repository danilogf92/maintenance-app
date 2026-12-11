<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\DataManagement\Operations\{ProtectedAccount, StartOperation};
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class ImportPendingData extends Command
{
    protected $signature = 'data:import-pending {--equipment : Carga equipos, clientes, centros e historiales} {--actor= : Correo del SuperAdmin que solicita la carga}';
    protected $description = 'Encola la importación del origen conectado y conserva los registros ya importados';

    public function handle(): int
    {
        try {
            $actor = $this->option('actor')
                ? User::where('email', $this->option('actor'))->first()
                : app(ProtectedAccount::class)->get();
            if (!$actor || !$actor->is_active || !$actor->hasRole('SuperAdmin')) {
                $this->error('Se requiere un SuperAdmin activo. Usa --actor=correo si necesitas seleccionar la cuenta.');
                return self::FAILURE;
            }
            auth()->setUser($actor);
            $run = app(StartOperation::class)->execute('import', equipmentOnly: (bool) $this->option('equipment'));
            $this->info('Importación en cola. Referencia: '.$run->id);
            $this->line('Consulta el progreso y descarga el resultado en Administración → Gestión de datos.');
            $this->line($this->option('equipment')
                ? 'Alcance: equipos (C), clientes (A), centros (B) e historiales (QC y RC).'
                : 'Se procesan todas las fuentes implementadas.');
            return self::SUCCESS;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) { foreach ($messages as $message) { $this->error($message); } }
            return self::FAILURE;
        } finally {
            auth()->forgetUser();
        }
    }
}
