@foreach($histories as $key => $history)
  <section class="record-editor-section">
   <h3>{{ \App\Modules\Equipment\Configuration\ReceivedFields::groups()['Referencias pendientes'][$key] }}</h3>
   <x-record-editor.source-details>
    @forelse($history['rows'] as $row)
     <div wire:key="history-{{ $key }}-{{ $row->id }}">
      <dt>{{ $history['names'][$row->{$history['column']}] ?? ($row->{$history['column']} ? 'Destino vinculado' : 'Destino pendiente') }}</dt>
      <dd>{{ $row->assigned_at ? ($row->date_only ? substr($row->assigned_at, 0, 10) : $row->assigned_at) : 'Sin fecha recibida' }} · Ninox {{ $row->source_id }}</dd>
      @foreach($row->issues ?? [] as $issue)
       <dd>{{ \App\Modules\DataManagement\Configuration\HistoryIssues::message($issue) }}</dd>
      @endforeach
     </div>
    @empty
     <div><dd>Sin registros de historial cargados.</dd></div>
    @endforelse
   </x-record-editor.source-details>
   @if($history['pending'])
    <p class="record-editor-hint">Referencias por conciliar {{ implode(', ', $history['pending']) }}</p>
   @endif
  </section>
 @endforeach
