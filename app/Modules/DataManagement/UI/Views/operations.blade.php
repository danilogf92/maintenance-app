<section class="dm-panel" wire:poll.5s>
 <div class="dm-section-title"><span class="admin-eyebrow">CENTRO DE DATOS</span><h3>Datos de la aplicación</h3></div>
 @if(auth()->user()->hasRole('SuperAdmin'))
  @php $busy = $operationRuns->contains(fn ($run) => !$run->finished_at); @endphp
  @include('data-management::operation-actions')
  @if($eraseOpen)
   <form wire:submit="confirmErase" class="dm-erase-confirm">
    <h4>Confirmar vaciado</h4>
    <p>Se eliminarán los datos y los demás usuarios. Se conservará <strong>{{ $protectedAccount?->email ?? 'Selecciona la cuenta protegida' }}</strong>, su acceso SuperAdmin, su institución y las definiciones de permisos. El origen de tu PC y los resultados de operaciones se conservan.</p>
    <label>Escribe BORRAR DATOS<input type="text" wire:model="confirmation" autocomplete="off"></label>
    <x-filament::button type="submit" color="danger" wire:loading.attr="disabled">Confirmar borrado</x-filament::button>
    <x-filament::button wire:click="cancelErase" color="gray">Cancelar</x-filament::button>
   </form>
  @endif
  <div class="dm-section-title dm-history-heading"><h3>Historial de operaciones</h3><span>Consulta el resultado de cada ejecución</span></div>
  @forelse($operationRuns as $operationRun)
   @php $result = app(\App\Modules\DataManagement\Operations\OperationReport::class)->payload($operationRun); @endphp
   <details class="dm-panel dm-run" wire:key="operation-{{ $operationRun->id }}" @if($loop->first) open @endif>
    @php
     $operationLabel = ['import'=>'Importar datos','erase'=>'Borrar datos','seed'=>'Seed de datos','seed_apply'=>'Aplicar seeder'][$operationRun->operation] ?? $operationRun->operation;
     if ($operationRun->operation === 'import' && ($operationRun->context['equipment_only'] ?? false)) {
      $operationLabel = 'Importar equipos e historiales';
     } elseif ($operationRun->operation === 'import' && ($operationRun->context['activities_only'] ?? false)) {
      $operationLabel = 'Importar informes y detalles de Ninox';
     }
     $statusLabel = ['queued'=>'En cola','processing'=>'Procesando','completed'=>'Completado','completed_with_observations'=>'Completado con observaciones','failed'=>'Fallido'][$operationRun->status] ?? $operationRun->status;
    @endphp
    <summary class="dm-run-summary"><span><strong>{{ $operationLabel }}</strong><small>{{ $operationRun->created_at->format('d/m/Y · H:i') }}</small></span><span class="admin-status" data-state="{{ $operationRun->status }}">{{ $statusLabel }}</span></summary>
    <p class="dm-help">{{ $operationRun->id }} · Versión {{ $operationRun->version }} · {{ $operationRun->context['actor'] ?? 'Usuario no disponible' }}</p>
    @if(isset($operationRun->context['batch']))
     @php $batch = $operationRun->context['batch']; @endphp
     <progress class="dm-progress" max="{{ max(1, $batch['total']) }}" value="{{ min($batch['processed'], max(1, $batch['total'])) }}" aria-label="Registros procesados"></progress>
     <p role="status">{{ number_format($operationRun->context['batch']['processed'],0,',','.') }} / {{ number_format($operationRun->context['batch']['total'],0,',','.') }} registros · {{ $operationRun->context['batch']['completed_batches'] }} lotes guardados.</p>
    @endif
    @if(!$operationRun->finished_at)<p role="status">{{ $operationRun->step ?: 'Esperando al worker' }}. Puedes seguir usando la aplicación.</p>
    @else
     <div class="dm-metrics">
      @foreach(['read'=>'Leídos','created'=>'Creados','updated'=>'Actualizados','existing'=>'Ya presentes','rejected'=>'Rechazados','conflict'=>'Conflictos','pending'=>'Pendientes','deleted'=>'Borrados'] as $key=>$label)
       <div class="dm-card"><span>{{ $label }}</span><strong>{{ number_format($result['totals'][$key],0,',','.') }}</strong></div>
      @endforeach
     </div>
     <p>Duración: {{ $result['duration_seconds'] === null ? 'No registrada' : $result['duration_seconds'].' s' }}.</p>
     @if($operationRun->operation==='seed' && ($operationRun->context['seed_mode'] ?? '')!=='direct')<p>{{ number_format($result['totals']['read'],0,',','.') }} registros incluidos en el seeder. Los datos de negocio no se han modificado.</p>@endif
     <p class="dm-next-action"><strong>Siguiente acción:</strong> {{ $result['next_action'] }}</p>
     <x-filament::button color="gray" wire:click="downloadOperation('{{ $operationRun->id }}')" wire:loading.attr="disabled">Descargar resultado</x-filament::button>
     @if($operationRun->operation==='seed' && ($operationRun->context['seed_mode'] ?? '')!=='direct' && in_array($operationRun->status,['completed','completed_with_observations'],true))
      <x-filament::button wire:click="downloadSeed('{{ $operationRun->id }}')" wire:loading.attr="disabled">Descargar seeder</x-filament::button>
     @endif
     @if($operationRun->operation==='import' && $operationRun->status==='failed' && ($operationRun->context['batch']['snapshot_ready'] ?? false) && !($operationRun->context['batch']['complete'] ?? false))
      <x-filament::button wire:click="resumeOperation('{{ $operationRun->id }}')" :disabled="$busy">Continuar importación</x-filament::button>
     @endif
     @include('data-management::operation-details')
    @endif
   </details>
  @empty<div class="dm-empty"><x-filament::icon icon="heroicon-o-inbox-stack" /><strong>Tu historial empieza aquí</strong><p>Todavía no hay operaciones con el nuevo flujo. Las cargas anteriores permanecen en Opciones avanzadas → Carga de datos.</p></div>@endforelse
 @else<p>Las operaciones generales y el acceso a paquetes seed están reservados al SuperAdmin.</p>@endif
</section>
