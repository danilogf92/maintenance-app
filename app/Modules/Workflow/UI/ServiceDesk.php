<?php

namespace App\Modules\Workflow\UI;

use App\Modules\Equipment\Configuration\Fields as EquipmentFields;
use App\Modules\Equipment\Queries\PrincipalComponent;
use App\Modules\Services\Configuration\Fields as ServiceFields;
use App\Modules\TechnicalReports\Actions\QueueTechnicalPdf;
use App\Modules\Tickets\Configuration\Fields as TicketFields;
use App\Modules\Workflow\Actions\CloseServiceTicket;
use App\Modules\Workflow\Configuration\Permissions;
use App\Modules\Workflow\Queries\VisibleRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ServiceDesk extends Component
{
    use WithPagination;

    #[Url] public string $search = '';
    #[Url] public string $filter = 'active';
    #[Url] public bool $mine = true;
    #[Url, Locked] public ?int $equipment = null;
    #[Url, Locked] public ?int $ticket = null;
    public string $notice = '';

    public function mount(): void
    {
        Permissions::authorize('tickets');
        if ($this->equipment) {
            VisibleRecords::query('equipment')->findOrFail($this->equipment);
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'filter', 'mine'], true)) {
            $this->resetPage();
        }
    }

    public function selectTicket(int $id): void
    {
        $this->ticketQuery()->findOrFail($id);
        $this->ticket = $id;
        $this->notice = '';
        $this->resetErrorBag();
    }

    public function startService(int $id): void
    {
        abort_unless($this->ticket, 404);
        Permissions::authorize('tickets', 'manage');
        Permissions::authorize('services', 'manage');

        DB::transaction(function () use ($id) {
            $ticket = $this->ticketQuery()->lockForUpdate()->findOrFail($this->ticket);
            $service = VisibleRecords::query('services')->where('ticket_id', $ticket->id)->lockForUpdate()->findOrFail($id);
            if (!in_array($ticket->status, ['open', 'in_progress'], true) || $ticket->ninoxImport()->exists()
                || $service->status !== 'draft' || $service->ninoxImport()->exists()) {
                throw ValidationException::withMessages(['closure' => 'El servicio ya no está disponible para iniciar la atención.']);
            }

            $service->status = 'in_progress';
            $service->lock_version++;
            $service->save();

            if ($ticket->status === 'open') {
                $ticket->status = 'in_progress';
                $ticket->lock_version++;
                $ticket->save();
            }
        }, 3);

        $this->notice = 'Servicio iniciado. El ticket está en atención.';
    }

    public function closeTicket(int $service): void
    {
        abort_unless($this->ticket, 404);
        app(CloseServiceTicket::class)->execute($this->ticket, $service);
        $this->notice = 'Servicio completado y ticket resuelto.';
    }

    public function generatePdf(int $id): void
    {
        abort_unless($this->ticket, 404);
        $this->ticketQuery()->findOrFail($this->ticket);
        VisibleRecords::query('technical_reports')->whereHas('service', fn ($query) => $query->where('ticket_id', $this->ticket))
            ->findOrFail($id);
        app(QueueTechnicalPdf::class)->execute($id);
        $this->notice = 'PDF en preparación. El enlace aparecerá cuando esté listo.';
    }

    private function ticketQuery()
    {
        return VisibleRecords::query('tickets')->when($this->equipment, fn ($query) => $query->where('equipment_id', $this->equipment));
    }

    public function render()
    {
        $canViewEquipment = Permissions::allows('equipment');
        $canViewServices = Permissions::allows('services');
        $canViewActivities = Permissions::allows('activities');
        $canViewReports = Permissions::allows('technical_reports');
        $canManageTickets = Permissions::allows('tickets', 'manage');
        $canManageServices = Permissions::allows('services', 'manage');
        $canSeeAll = Gate::allows('workflow.view_all');

        $base = $this->ticketQuery()->when($this->mine, fn ($query) => $query->where('technician_id', auth()->id()))
            ->with('technician:id,name');
        if ($canViewEquipment) {
            $base->with('equipment:id,name,code');
        }
        $search = mb_substr(trim($this->search), 0, 120);
        $tickets = (clone $base)->when($search !== '', fn ($query) => $query->where(
            fn ($match) => $match->whereLike('subject', '%'.$search.'%')->orWhereLike('code', '%'.$search.'%')
        ))->when(in_array($this->filter, ['active', 'overdue'], true), fn ($query) => $query->whereIn('status', ['open', 'in_progress']))
            ->when($this->filter === 'overdue', fn ($query) => $query->where('due_at', '<', now()))
            ->when($this->filter === 'closed', fn ($query) => $query->whereIn('status', ['resolved', 'cancelled', 'historical']))
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')->orderByDesc('id')->paginate(15);

        $selected = $this->ticket ? $this->ticketQuery()->with('technician:id,name')
            ->when($canViewEquipment, fn ($query) => $query->with('equipment:id,name,code,status,principal_component_id'))
            ->withExists('ninoxImport')->findOrFail($this->ticket) : null;
        $equipmentStatus = null;
        if ($canViewEquipment && $selected?->equipment) {
            $record = $selected->equipment;
            $equipmentStatus = EquipmentFields::statuses()[$record->status] ?? $record->status;
            if ($record->status === 'unknown') {
                $components = $record->components()->when($record->principal_component_id, fn ($query) => $query->whereKey($record->principal_component_id))
                    ->get(['id', 'import_payload']);
                $equipmentStatus = PrincipalComponent::status(PrincipalComponent::matches($components, $record->principal_component_id)) ?? $equipmentStatus;
            }
        }
        $services = collect();
        if ($selected && $canViewServices) {
            $services = VisibleRecords::query('services')->where('ticket_id', $selected->id)->withExists('ninoxImport')
                ->when($canViewActivities, fn ($query) => $query->withCount('activities')->with([
                    'activities' => fn ($activity) => $activity->orderByDesc('id')->limit(5),
                ]))
                ->when($canViewReports, fn ($query) => $query->with(['reports:id,service_id,code,revision', 'reports.lastGeneration']))
                ->orderByDesc('service_date')->orderByDesc('id')->get();
        }

        return view('livewire.operations.service-desk', compact(
            'tickets', 'selected', 'services', 'equipmentStatus', 'canSeeAll', 'canManageTickets', 'canManageServices', 'canViewActivities', 'canViewReports'
        ) + [
            'ticketStatuses' => TicketFields::statuses(), 'priorities' => TicketFields::priorities(),
            'serviceStatuses' => ServiceFields::statuses(), 'canAddActivity' => Permissions::allows('activities', 'manage'),
            'canAddReport' => Permissions::allows('technical_reports', 'manage'),
        ])->layout('components.layouts.app');
    }
}
