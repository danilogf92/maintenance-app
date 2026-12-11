@if(!$report)<p class="record-editor-hint">Completa General y Plantilla para crear la primera revisión.</p>
@else
 @php($snapshot = $report->snapshot)
 @php($data = $snapshot['data'] ?? [])
 <section class="record-editor-section report-review">
  <h3>Datos capturados · R{{ $report->revision }} · Borrador</h3>
  <p class="record-editor-hint">Esta revisión conserva los datos guardados. Los cambios posteriores en el servicio no se incorporan hasta actualizarla.</p>
  <dl class="report-context">
   @foreach(['Informe' => data_get($data,'report.title'), 'Servicio' => data_get($data,'service.number'), 'Tipo' => data_get($data,'service.type'), 'Fecha del servicio' => data_get($data,'service.date'), 'Ticket' => data_get($data,'ticket.number'), 'Institución' => data_get($data,'institution.name'), 'Cliente' => data_get($data,'client.name'), 'Equipo' => data_get($data,'equipment.name'), 'Fabricante' => data_get($data,'equipment.manufacturer'), 'Marca' => data_get($data,'equipment.brand'), 'Modelo' => data_get($data,'equipment.model'), 'Serie' => data_get($data,'equipment.serial'), 'Técnico' => data_get($data,'technician.name')] as $label => $value)
    <div><dt>{{ $label }}</dt><dd>{{ $value ?: 'Sin registrar' }}</dd></div>
   @endforeach
   <div><dt>Diseño capturado</dt><dd>{{ data_get($snapshot,'metadata.template_version') ? 'Versión publicada '.data_get($snapshot,'metadata.template_version') : 'Diseño en borrador' }}</dd></div>
   <div><dt>Capturado el</dt><dd>{{ data_get($snapshot,'metadata.captured_at') ? \Carbon\Carbon::parse(data_get($snapshot,'metadata.captured_at'))->format('d/m/Y H:i') : 'Sin registrar' }}</dd></div>
  </dl>
  <details open><summary>Resumen del servicio</summary><p>{{ data_get($data,'service.summary') ?: 'Sin registrar' }}</p></details>
  <details open><summary>Protocolos aplicados ({{ count($data['protocols'] ?? []) }})</summary>
   @forelse($data['protocols'] ?? [] as $protocol)
    <p><strong>{{ $protocol['name'] ?? $protocol['code'] ?? 'Protocolo' }}</strong>
     @if(isset($protocol['version'])) · Versión {{ $protocol['version'] }} @endif
     @if(isset($protocol['step_count'])) · {{ $protocol['step_count'] }} pasos aplicados @endif
    </p>
   @empty
    <p>{{ array_key_exists('protocols', $data) ? 'No hay protocolos aplicados.' : 'Actualiza los datos para capturar los protocolos de este servicio.' }}</p>
   @endforelse
  </details>
  @foreach(['activities' => 'Actividades y evidencias', 'components' => 'Componentes registrados'] as $section => $label)
   <details @if($section === 'activities') open @endif>
    <summary>{{ $label }} ({{ count($data[$section] ?? []) }})</summary>
    @forelse($data[$section] ?? [] as $row => $entry)
     <article class="report-activity">
      <strong style="white-space:pre-line">{{ $entry['description'] }}</strong>
      @if(!empty($entry['protocol_step']))
       @php($step = $entry['protocol_step'])
       <p>{{ $step['protocol_name'] ?? $step['protocol_code'] ?? 'Protocolo' }}
        @if(isset($step['step_number'])) · Paso {{ $step['step_number'] }} @endif
        @if(filled($step['range'] ?? null)) · Rango {{ $step['range'] }} @endif
       </p>
      @endif
      <p>{{ $entry['result'] ?: 'Resultado pendiente' }}</p>
      @foreach($entry['photos'] ?? [] as $photoIndex => $photo)
       <a href="{{ route('workflow.report-evidence', [$report->id, $report->revision, $section, $row, $photoIndex]) }}"
        target="_blank" rel="noopener" class="ops-button">{{ $photo['caption'] ?? 'Fotografía '.($photoIndex + 1) }}</a>
      @endforeach
     </article>
    @empty<p>Sin registros en esta revisión.</p>@endforelse
   </details>
  @endforeach
  <details><summary>Recomendaciones</summary>@forelse($data['recommendations'] ?? [] as $text)<p>{{ $text }}</p>@empty<p>Sin registrar</p>@endforelse</details>
  @if($canManage)<button type="button" class="ops-button" wire:click="refreshReportData({{ $editingId }}, '{{ $editorSession }}')" wire:loading.attr="disabled">Actualizar datos · Nueva revisión</button>@endif
  @if($pdfNotice)<p role="status">{{ $pdfNotice }}</p>@endif
 </section>
@endif
