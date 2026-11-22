<details class="dm-panel"><summary>Historial de actualizaciones · {{ count($updateResults) }}</summary>
 @forelse($updateResults as $update)
  <article class="dm-panel" wire:key="update-{{ $update['id'] }}">
   <h4>{{ $update['from_version'] ?? 'Versión anterior no registrada' }} → {{ $update['to_version'] ?? 'Versión no registrada' }}</h4>
   <p>{{ $update['started_at'] ?? '' }} · {{ ['processing'=>'Procesando','completed'=>'Completado','completed_with_observations'=>'Completado con observaciones','failed'=>'Fallido'][$update['status']] }}</p>
   <p>{{ $update['phase'] ?? '' }}</p><p><strong>Siguiente acción:</strong> {{ $update['next_action'] ?? '' }}</p>
   @if(isset($update['changes']))<p>{{ $update['changes']['created'] ?? 0 }} archivos nuevos · {{ $update['changes']['modified'] ?? 0 }} modificados · {{ $update['changes']['unchanged'] ?? 0 }} sin cambios</p>@endif
   <details><summary>Ver comprobaciones</summary><ul>@foreach($update['steps'] ?? [] as $step)<li>{{ $step['label'] ?? '' }} · {{ $step['status'] ?? '' }}</li>@endforeach</ul></details>
   <x-filament::button color="gray" wire:click="downloadUpdate('{{ $update['id'] }}')" wire:loading.attr="disabled">Descargar resultado de actualización</x-filament::button>
  </article>
 @empty<p>Las actualizaciones anteriores a 11.66.0 no guardaban este resumen. Se registrarán las nuevas ejecuciones.</p>@endforelse
</details>
