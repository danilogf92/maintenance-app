<?php

namespace App\Modules\Workflow\Actions;

use App\Modules\Workflow\Configuration\Permissions;
use App\Modules\Workflow\Queries\VisibleRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseServiceTicket
{
    public function execute(int $ticketId, int $serviceId): void
    {
        Permissions::authorize('tickets', 'manage');
        Permissions::authorize('services', 'manage');
        Permissions::authorize('activities');
        Permissions::authorize('technical_reports');

        DB::transaction(function () use ($ticketId, $serviceId) {
            $ticket = VisibleRecords::query('tickets')->lockForUpdate()->findOrFail($ticketId);
            $service = VisibleRecords::query('services')->where('ticket_id', $ticket->id)
                ->lockForUpdate()->findOrFail($serviceId);

            if (!in_array($ticket->status, ['open', 'in_progress'], true) || $ticket->ninoxImport()->exists()
                || !in_array($service->status, ['draft', 'in_progress', 'completed'], true) || $service->ninoxImport()->exists()) {
                throw ValidationException::withMessages(['closure' => 'El ticket o el servicio ya no admite el cierre desde esta bandeja.']);
            }

            if ($ticket->services()->whereKeyNot($service->id)->whereIn('status', ['draft', 'in_progress'])->exists()) {
                throw ValidationException::withMessages(['closure' => 'Completa o cancela los demás servicios abiertos antes de resolver este ticket.']);
            }

            $hasActivities = $service->activities()->exists();
            $hasReport = $service->reports()->where('revision', '>', 0)->exists();
            if (!$hasActivities || !$hasReport || blank($service->summary)) {
                throw ValidationException::withMessages(['closure' => 'Guarda el resumen del servicio, al menos una actividad y el informe técnico antes de cerrar.']);
            }

            if ($service->status !== 'completed') {
                $service->status = 'completed';
                $service->lock_version++;
                $service->save();
            }

            $ticket->status = 'resolved';
            $ticket->lock_version++;
            $ticket->save();
        }, 3);
    }
}
