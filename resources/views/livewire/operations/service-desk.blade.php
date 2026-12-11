<div class="service-desk" x-data>
    <header class="service-desk-header mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('operations.tickets') }}" class="text-sm font-semibold underline">Volver a Tickets</a>
            <h1 class="mt-1 text-2xl font-bold">Bandeja de atención</h1>
        </div>
        @if($canManageTickets)
            <a class="ops-primary inline-flex min-h-11 items-center gap-2 rounded-lg px-4"
                href="{{ $equipment ? route('operations.tickets', ['new_for_equipment' => $equipment]) : route('operations.tickets', ['new_ticket' => 1]) }}">
                <x-ui.icon name="plus" class="size-4" /> Nuevo ticket
            </a>
        @endif
    </header>

    <div class="service-desk-grid">
        <section class="service-desk-panel p-3" aria-label="Cola de tickets">
            <div class="grid gap-2">
                <input class="min-h-11 w-full rounded-lg border px-3" type="search"
                    wire:model.live.debounce.350ms="search" placeholder="Buscar código o asunto" aria-label="Buscar código o asunto">
                <div class="flex flex-wrap items-center gap-3">
                    <select class="min-h-11 rounded-lg border px-2" wire:model.live="filter" aria-label="Estado de los tickets">
                        <option value="active">En atención o abiertos</option>
                        <option value="overdue">Vencidos</option>
                        <option value="closed">Historial</option>
                        <option value="all">Todos</option>
                    </select>
                    @if($canSeeAll)
                        <label class="inline-flex min-h-11 items-center gap-2 text-sm">
                            <input type="checkbox" wire:model.live="mine"> Mis tickets
                        </label>
                    @endif
                </div>
            </div>
            <div class="my-3 space-y-2">
                @forelse($tickets as $item)
                    @php($overdue = $item->due_at?->isPast() && in_array($item->status, ['open', 'in_progress'], true))
                    <button type="button" wire:key="desk-ticket-{{ $item->id }}" x-on:click="await $wire.selectTicket({{ $item->id }}); $refs.detail.focus({preventScroll:true}); if (matchMedia('(max-width: 1023px)').matches) $refs.detail.scrollIntoView({block:'start'})"
                        aria-pressed="{{ $selected?->id === $item->id ? 'true' : 'false' }}"
                        class="service-desk-ticket">
                        <span class="block break-words font-semibold">{{ $item->subject }}</span>
                        <span class="block text-sm opacity-75">{{ $item->code }} · {{ $ticketStatuses[$item->status] ?? $item->status }}</span>
                        @if(isset($item->equipment))
                            <span class="block break-words text-sm">{{ $item->equipment->name }}</span>
                        @endif
                        <span class="block break-words text-sm">{{ $item->technician?->name ?? 'Sin técnico' }} · {{ $priorities[$item->priority] ?? $item->priority }}</span>
                        @if($item->due_at)
                            <time datetime="{{ $item->due_at->toIso8601String() }}" class="block text-xs {{ $overdue ? 'font-semibold text-red-700 dark:text-red-300' : '' }}">
                                {{ $overdue ? 'Vencido · ' : 'Compromiso · ' }}{{ $item->due_at->format('d/m/Y H:i') }}
                            </time>
                        @endif
                    </button>
                @empty
                    <p class="px-2 py-4 text-sm">No hay tickets para estos filtros.</p>
                @endforelse
            </div>
            {{ $tickets->links() }}
        </section>

        <section x-ref="detail" tabindex="-1" class="service-desk-panel p-4" aria-label="Detalle del ticket">
            @if($selected)
                @php($active = !$selected->ninox_import_exists && in_array($selected->status, ['open', 'in_progress'], true))
                <header class="flex flex-wrap justify-between gap-2 border-b pb-4">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold tracking-wide">{{ $selected->code }} · {{ $ticketStatuses[$selected->status] ?? $selected->status }}</p>
                        <h2 class="break-words text-xl font-bold">{{ $selected->subject }}</h2>
                        @if(isset($selected->equipment)) <p class="break-words text-sm">{{ $selected->equipment->name }} · {{ $selected->equipment->code }} · {{ $equipmentStatus }}</p> @endif
                        <p class="text-sm">{{ $selected->technician?->name ?? 'Sin técnico' }} · {{ $priorities[$selected->priority] ?? $selected->priority }}</p>
                        @if($selected->due_at)<p class="text-sm">Compromiso {{ $selected->due_at->format('d/m/Y H:i') }}</p>@endif
                    </div>
                    <a class="inline-flex min-h-11 items-center self-start rounded-lg border px-3 text-sm font-semibold" href="{{ route('operations.tickets', ['record' => $selected->id]) }}">Abrir ficha del ticket</a>
                </header>
                @if(filled($selected->description))
                    <p class="my-3 whitespace-pre-wrap break-words text-sm">{{ $selected->description }}</p>
                @endif
                @if($notice)<p class="mt-3 rounded-lg border px-3 py-2 text-sm" role="status">{{ $notice }}</p>@endif
                @error('closure')<p class="mt-3 rounded-lg border border-red-300 p-3 text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>@enderror
                @if($active && $canManageServices)
                    <a class="ops-primary my-4 inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold" href="{{ route('operations.services', ['new_for_ticket' => $selected->id]) }}">Nuevo servicio</a>
                @endif
                @forelse($services as $service)
                    @php($editable = $active && !$service->ninox_import_exists && in_array($service->status, ['draft', 'in_progress', 'completed'], true))
                    <article wire:key="desk-service-{{ $service->id }}" class="mt-3 min-w-0 rounded-xl border p-3 sm:p-4">
                        <h3 class="break-words font-bold">{{ $service->service_type }}</h3>
                        <p class="text-sm">{{ $service->service_date?->format('d/m/Y') }} · {{ $serviceStatuses[$service->status] ?? $service->status }}</p>
                        @if($service->summary)<p class="my-2 whitespace-pre-wrap break-words text-sm">{{ \Illuminate\Support\Str::limit($service->summary, 240) }}</p>@endif
                        <div class="my-3 flex flex-wrap gap-2">
                            <a class="inline-flex min-h-11 items-center rounded-lg border px-3 text-sm" href="{{ route('operations.services', ['record' => $service->id]) }}">Abrir servicio</a>
                            @if($editable && $service->status === 'draft' && $canManageTickets && $canManageServices)
                                <button class="ops-primary inline-flex items-center rounded-lg px-3 text-sm" type="button"
                                    wire:loading.attr="disabled" wire:click="startService({{ $service->id }})">Iniciar atención</button>
                            @endif
                            @if($editable && $canAddActivity)
                                <a class="inline-flex min-h-11 items-center rounded-lg border px-3 text-sm" href="{{ route('operations.activities', ['new_for_service' => $service->id]) }}">Actividad y fotos</a>
                            @endif
                            @if($editable && $canAddReport)
                                <a class="inline-flex min-h-11 items-center rounded-lg border px-3 text-sm" href="{{ route('operations.technical_reports', ['new_for_service' => $service->id]) }}">Nuevo informe</a>
                            @endif
                        </div>
                        @if($canViewActivities && $service->activities_count)
                            <h4 class="text-sm font-semibold">Actividades recientes · {{ $service->activities_count }}</h4>
                            <ul class="mb-3 space-y-1">
                                @foreach($service->activities as $activity)
                                    <li wire:key="desk-activity-{{ $activity->id }}" class="break-words text-sm">
                                        <a class="underline" href="{{ route('operations.activities', ['record' => $activity->id]) }}">{{ \Illuminate\Support\Str::limit($activity->description, 100) }}</a>
                                        @if(count($activity->photos ?? [])) · {{ count($activity->photos) }} fotos @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if($canViewReports && $service->reports->isNotEmpty())
                            <h4 class="text-sm font-semibold">Informes técnicos</h4>
                            @foreach($service->reports as $report)
                                @php
                                    $pdf = $report->lastGeneration;
                                    $currentPdf = $pdf && (int) $pdf->report_revision === (int) $report->revision && $pdf->expires_at?->isFuture();
                                    $pending = $currentPdf && in_array($pdf->status, ['queued', 'processing'], true);
                                @endphp
                                <div wire:key="desk-report-{{ $report->id }}" class="flex flex-wrap items-center justify-between gap-2 border-t py-1 text-sm"
                                    @if($pending) wire:poll.8s.visible @endif>
                                    <a class="underline" href="{{ route('operations.technical_reports', ['record' => $report->id]) }}">{{ $report->code }} · R{{ $report->revision }}</a>
                                    @if($currentPdf && $pdf->status === 'ready')
                                        <a class="inline-flex min-h-11 items-center rounded-lg border px-3" href="{{ route('workflow.pdf', ['report' => $report->id, 'generation' => $pdf->id]) }}">Abrir PDF</a>
                                    @elseif($pending)
                                        <span role="status">Preparando PDF…</span>
                                    @elseif($report->revision > 0)
                                        <button class="min-h-11 rounded-lg border px-3" type="button" wire:loading.attr="disabled"
                                            wire:click="generatePdf({{ $report->id }})">{{ $currentPdf && $pdf->status === 'failed' ? 'Reintentar PDF' : 'Generar PDF' }}</button>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                        @if($editable && $canManageTickets && $canManageServices && $canViewActivities && $canViewReports)
                            <button type="button" class="ops-primary mt-3 inline-flex min-h-11 items-center rounded-lg px-3 text-sm"
                                wire:loading.attr="disabled" wire:confirm="¿Completar el servicio y marcar el ticket como resuelto?"
                                wire:click="closeTicket({{ $service->id }})">Cerrar intervención</button>
                        @endif
                    </article>
                @empty
                    <p class="mt-3 text-sm">No hay servicios visibles para este ticket.</p>
                @endforelse
            @else
                <p class="text-sm">Selecciona un ticket para ver sus servicios y continuar la atención.</p>
            @endif
        </section>
    </div>
</div>
