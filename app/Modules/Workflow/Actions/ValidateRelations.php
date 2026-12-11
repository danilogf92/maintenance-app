<?php

namespace App\Modules\Workflow\Actions;

use App\Modules\Workflow\Configuration\FormFields;
use App\Modules\Workflow\Queries\VisibleRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ValidateRelations
{
    public function execute(string $module, array $data, ?Model $old): array
    {
        $relations = ['equipment' => ['client_id' => 'clients'], 'tickets' => ['equipment_id' => 'equipment'],
            'services' => ['ticket_id' => 'tickets'], 'activities' => ['service_id' => 'services'],
            'technical_reports' => ['service_id' => 'services']];
        foreach ($relations[$module] ?? [] as $field => $parent) {
            if ($module === 'equipment' && $old && (string) $old->$field === (string) ($data[$field] ?? null)) {
                continue;
            }
            if ($module === 'equipment' && empty($data[$field])) {
                continue;
            }
            VisibleRecords::query($parent)->findOrFail($data[$field]);
        }
        if ($module === 'equipment' && !empty($data['client_id']) && (int) $old?->client_id !== (int) $data['client_id'] && ! VisibleRecords::query('clients')->findOrFail($data['client_id'])->active) {
            throw ValidationException::withMessages(['client_id' => 'El cliente está inactivo.']);
        }
        if ($module === 'tickets' && (! $old || (int) $old->technician_id !== (int) $data['technician_id']) && ! array_key_exists($data['technician_id'], FormFields::technicians())) {
            throw ValidationException::withMessages(['technician_id' => 'Selecciona un técnico activo autorizado.']);
        }
        if ($module === 'tickets') { $data = app(\App\Modules\Tickets\Actions\TicketOriginValues::class)->execute($data, $old); }
        if ($module === 'equipment') { $data = app(\App\Modules\Catalogs\Actions\EquipmentCatalogValues::class)->execute($data, $old); }
        if ($module === 'equipment' && !empty($data['principal_component_id'])
            && (!$old || !$old->components()->whereKey($data['principal_component_id'])->exists())) {
            throw ValidationException::withMessages(['principal_component_id' => 'Selecciona un componente de este equipo.']);
        }
        if ($module === 'equipment' && !empty($data['sales_advisor_id'])
            && (int) $old?->sales_advisor_id !== (int) $data['sales_advisor_id']
            && !\App\Models\User::whereKey($data['sales_advisor_id'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['sales_advisor_id' => 'Selecciona un asesor activo.']);
        }
        $this->protectHistory($module, $data, $old);
        if ($module === 'services') {
            $ticket = VisibleRecords::query('tickets')->findOrFail($data['ticket_id']);
            $data['technician_id'] = $old && (int) $old->ticket_id === (int) $ticket->id ? $old->technician_id : $ticket->technician_id;
        }

        return $data;
    }

    private function protectHistory(string $module, array $data, ?Model $old): void
    {
        if (! $old) { return; }
        $protected = match ($module) {
            'tickets' => $old->services()->exists() ? ['equipment_id', 'technician_id'] : [],
            'activities' => $old->protocol_application_id ? ['service_id'] : [],
            'services' => ($old->activities()->exists() || $old->reports()->exists()) ? ['ticket_id'] : [],
            default => [],
        };
        foreach ($protected as $field) {
            if ((string) $old->$field !== (string) ($data[$field] ?? '')) {
                throw ValidationException::withMessages([$field => 'Esta relación ya tiene historial y no puede cambiarse en el borrador actual.']);
            }
        }
    }
}
