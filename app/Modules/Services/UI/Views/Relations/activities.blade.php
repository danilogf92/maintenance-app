<div>
 <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
  <h3 class="text-sm font-semibold">Actividades y hallazgos ({{ $items->total() + count($pending) }})</h3>
  @if($canCreate)
   <a class="ops-button" href="{{ route('operations.activities', ['new_for_service' => $serviceId]) }}">Nueva actividad</a>
  @endif
 </div>
 <input class="record-related-search" type="search" wire:model.live.debounce.350ms="search" placeholder="Buscar código, descripción o resultado…" aria-label="Buscar actividades">
 @if($pending)
  <div class="mb-3 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-950">
   <p>{{ count($pending) }} actividades de Ninox pendientes de vincular.</p>
   @if($canImport)
    <button type="button" class="ops-button" wire:click="importActivities" wire:loading.attr="disabled" wire:target="importActivities">Cargar actividades de este informe</button>
   @endif
   <details><summary>Ver identificadores de origen</summary><p>{{ implode(', ', $pending) }}</p></details>
  </div>
 @endif
 @error('operation')<p role="alert">{{ $message }}</p>@enderror
 @if($importNotice)
  <p role="status">{{ $importNotice }}</p>
  <button type="button" class="ops-button" wire:click="$refresh">Actualizar tabla</button>
 @endif
 @if($originalActivities)
  @include('services::original-activities')
 @else
 <div class="overflow-x-auto">
  <table class="record-related-table" aria-label="Actividades y hallazgos del informe">
   <thead><tr>
    <th scope="col">N.º</th><th scope="col">Paso</th><th scope="col">Estado</th><th scope="col">Resultado</th><th scope="col">Tipo</th>
    <th scope="col">Descripción de actividad</th><th scope="col">Foto de actividad</th><th scope="col">Descripción de hallazgo</th><th scope="col">Foto de hallazgo</th>
   </tr></thead>
   <tbody>
    @foreach($items as $activity)
     @php($entry = $source->get($activity->id))
     @php($fields = $entry['fields'] ?? [])
     @php($step = $activity->protocol_snapshot ?? [])
     <tr wire:key="service-activity-{{ $activity->id }}">
      <td><a href="{{ route('operations.activities', ['record' => $activity->id]) }}">{{ $entry['id'] ?? $activity->code }}</a></td>
      <td>{{ $step['step_number'] ?? (is_scalar($fields['step'] ?? null) ? $fields['step'] : '—') }}</td>
      <td>{{ is_scalar($fields['status'] ?? null) ? $fields['status'] : '—' }}</td>
      <td>{{ $entry ? (is_scalar($fields['result'] ?? null) ? $fields['result'] : '—') : ($activity->result ?: '—') }}</td>
      <td>{{ $step['type'] ?? (is_scalar($fields['type'] ?? null) ? $fields['type'] : '—') }}</td>
      <td style="min-width:12rem;white-space:pre-wrap">{{ $activity->description }}</td>
      <td>
       @if($entry)
        @include('services::activity-thumbnails', ['photos' => $entry['files']->get('activity_photo', [])])
       @else
        @forelse(array_values($activity->photos ?? []) as $index => $photo)
         @php($url = route('workflow.photo', [$activity->id, $index]))
         <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="Foto {{ $index + 1 }} de actividad" width="62" height="48" loading="lazy" style="object-fit:contain"></a>
        @empty — @endforelse
       @endif
      </td>
      <td style="min-width:10rem;white-space:pre-wrap">{{ $entry ? ($activity->result ?: '—') : '—' }}</td>
      <td>@include('services::activity-thumbnails', ['photos' => $entry ? $entry['files']->get('issue_photo', []) : []])</td>
     </tr>
    @endforeach
    @include('services::pending-activity-rows')
    @if($items->isEmpty() && $pendingRows->isEmpty())
     <tr><td colspan="9">{{ trim($search) === '' ? 'Aún no hay actividades vinculadas a este informe.' : 'Ninguna actividad coincide con la búsqueda.' }}</td></tr>
    @endif
   </tbody>
  </table>
 </div>
 <div class="mt-3">{{ $items->links() }}</div>
 @endif
</div>
