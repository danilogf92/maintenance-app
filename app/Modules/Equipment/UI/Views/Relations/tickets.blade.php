<div>
 <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
 <h3 class="text-sm font-semibold">Tickets de este equipo</h3>
 <div class="flex flex-wrap items-center gap-2">
 <a class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm font-semibold" href="{{ route('operations.service-desk', ['equipment' => $equipmentId, 'mine' => 0, 'filter' => 'all']) }}"><x-ui.icon name="wrench" class="size-4" /> Bandeja de atención</a>
 @if(\App\Modules\Workflow\Configuration\Permissions::allows('tickets', 'manage'))
 <a style="display:inline-flex;align-items:center;gap:.45rem;padding:.5rem .8rem;border-radius:.5rem;white-space:nowrap;font-size:.875rem" class="ops-primary" href="{{ route('operations.tickets', ['new_for_equipment' => $equipmentId]) }}"><x-ui.icon name="plus" class="size-4" /><span>Nuevo ticket</span></a>
 @endif
 </div>
 </div>
 <input class="record-related-search" type="search" wire:model.live.debounce.350ms="search" placeholder="Buscar código o asunto…" aria-label="Buscar tickets relacionados">
 <div style="overflow:auto"><table class="record-related-table"><thead><tr><th>Código</th><th>Asunto</th><th>Técnico</th><th>Estado</th><th>Prioridad</th><th>Apertura</th></tr></thead>
 <tbody>@forelse($items as $ticket)
  <tr wire:key="equipment-ticket-{{ $ticket->id }}"><td><a href="{{ route('operations.tickets', ['record' => $ticket->id]) }}"><x-ui.icon name="ticket" />{{ $ticket->code }}</a></td>
   <td>{{ $ticket->subject }}</td><td>{{ $ticket->technician?->name ?: '—' }}</td>
   <td>{{ \App\Modules\Tickets\Configuration\Fields::statuses()[$ticket->status] ?? $ticket->status }}</td>
   <td>{{ \App\Modules\Tickets\Configuration\Fields::priorities()[$ticket->priority] ?? $ticket->priority }}</td>
   <td>{{ $ticket->opened_at?->format('d/m/Y H:i') }}</td></tr>
 @empty<tr><td colspan="6">No hay tickets visibles para este equipo.</td></tr>@endforelse</tbody></table></div>
 {{ $items->links() }}
</div>
