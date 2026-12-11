<!doctype html>
<html lang="es">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width, initial-scale=1">
 <title>Reporte de servicio técnico · {{ $record->code }}</title>
 <style>
  *{box-sizing:border-box}body{margin:0;background:#f1f5f8;color:#142632;font:15px/1.5 system-ui,sans-serif}
  main{max-width:70rem;margin:1.5rem auto;background:#fff;padding:clamp(1rem,4vw,2.5rem);border-radius:1rem}
  nav{display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem}nav a,nav button{font:inherit;color:#145d63;background:#fff;border:1px solid #a7bfc2;border-radius:.5rem;padding:.45rem .8rem;text-decoration:none}
  h1{font-size:clamp(1.35rem,4vw,2rem);line-height:1.15;margin:0}header p{margin:.4rem 0;color:#31515b}
  section{margin-top:1.25rem}h2{font-size:1rem;background:#165e64;color:#fff;padding:.45rem .75rem;margin:0 0 .65rem;border-radius:.35rem}
  .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,19rem),1fr));gap:1rem}
  dl{margin:0}dl div{display:grid;grid-template-columns:minmax(5rem,1fr) 2fr;gap:.5rem;padding:.25rem .4rem;border-bottom:1px solid #e8eef0}
  dt{font-weight:600}dd{margin:0;overflow-wrap:anywhere}article{padding:.75rem;border-bottom:1px solid #dfe9eb}
  .text{white-space:pre-wrap;overflow-wrap:anywhere}.meta{color:#42616b;font-size:.875rem}
  .photos{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,10rem),1fr));gap:.75rem;margin:.75rem 0 0}
  .photos figure{margin:0;min-width:0;break-inside:avoid}
  .photos figcaption{font-size:.75rem;color:#42616b;overflow-wrap:anywhere;margin-top:.25rem}
  .photos img{display:block;width:100%;height:clamp(7rem,18vw,10rem);object-fit:contain;background:#eef2f4;border:1px solid #dfe9eb;border-radius:.5rem}
  .document-img{display:block;max-width:min(100%,18rem);max-height:10rem;object-fit:contain;margin:.4rem 0}
  .report-note{padding:.75rem 1rem;background:#fff7e6;border:1px solid #e6cc98;border-radius:.45rem;color:#634610}
  article{overflow-wrap:anywhere} header{padding-bottom:1rem;border-bottom:2px solid #165e64}
  a{color:#165e64}@media(max-width:720px){main{margin:0;border-radius:0}}
  .report-table-wrap{overflow-x:auto}
  .report-table{width:100%;min-width:36rem;border-collapse:collapse;text-align:left;font-size:.9rem}
  .report-table th,.report-table td{padding:.65rem;vertical-align:top;border:1px solid #dfe9eb}
  .report-table th{background:#e9f3f3;color:#165e64}
  .report-table td:last-child{width:30%}
  .report-table .photos{margin-top:0;grid-template-columns:repeat(auto-fit,minmax(min(100%,7rem),1fr))}
  @media print{.report-table{min-width:0}.report-table-wrap{overflow:visible}.report-table thead{display:table-header-group}.report-table img{max-height:9rem}}
  @media print{body{background:#fff;font-size:11pt}nav{display:none}main{margin:0;padding:0;max-width:none}h2{background:#fff;color:#165e64;border-bottom:1px solid #165e64;break-after:avoid}a{color:inherit}}
 </style>
</head>
<body><main>
 <nav aria-label="Acciones del reporte">
  <a href="{{ route('operations.services', ['record' => $record->id]) }}">Volver al servicio</a>
  @if($originalDocument)
   <a href="{{ route('services.document', [$record->id, $originalDocument->id]) }}" target="_blank" rel="noopener">Ver informe original de Ninox</a>
  @elseif($originalAvailable)
   <a href="{{ route('services.original-evidence', $record->id) }}" target="_blank" rel="noopener">Ver informe original de Ninox</a>
  @endif
  <button type="button" id="print-report">Imprimir / guardar PDF</button>
 </nav>
 <header>
  <h1>Reporte de servicio técnico</h1>
  <p>{{ $origin['report_code'] ?? $record->code }} · {{ $record->service_type ?? 'Servicio técnico' }}</p>
  @if($ticket)<p>Ticket {{ $ticket->code }}</p>@endif
 </header>
 <div class="grid">
  <section><h2>Cliente y servicio</h2><dl>
   @foreach([
    'Cliente' => \App\Modules\Workflow\Configuration\Permissions::allows('clients') ? ($equipment?->client?->name ?? $origin['client_name'] ?? null) : null,
    'Institución' => \App\Modules\Workflow\Configuration\Permissions::allows('institutions') ? ($institution?->name ?? $origin['institution_name'] ?? null) : null,
    'Fecha' => $record->service_date?->format('d/m/Y'),
    'Técnico' => $record->technician?->name ?? $origin['engineer_assigned'] ?? null,
    'Estado del servicio' => $status,
   ] as $label => $value)
    @if(is_scalar($value) && filled($value))<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endif
   @endforeach
  </dl></section>
  <section><h2>Equipo atendido</h2>
   @if($equipment)<dl>
    @foreach(['Equipo'=>$equipment->name,'Marca'=>$equipment->brand,'Modelo'=>$equipment->model,'Serie'=>$equipment->serial,'Ubicación'=>$equipment->location] as $label=>$value)
     <div><dt>{{ $label }}</dt><dd>{{ $value ?: '—' }}</dd></div>
    @endforeach
   </dl>@else<p>Equipo vinculado no disponible.</p>@endif
   @if(filled($ticket?->subject))<p><strong>Requerimiento</strong> {{ $ticket->subject }}</p>@endif
  </section>
 </div>
 @if(filled($record->summary))<section><h2>Resumen de la intervención</h2><p class="text">{{ $record->summary }}</p></section>@endif
 <section><h2>Componentes en sitio</h2>
  @forelse($components as $component)
   <article><strong>{{ $component->component_type ?: $component->code }}</strong>
    @if($component->description)<div class="text">{{ $component->description }}</div>@endif
    <div class="meta">{{ collect([$component->code, $component->serial_number, $component->state])->filter()->implode(' · ') }}</div>
    @include('services::report-photos', ['files' => $componentFiles->get($component->id, [])])
   </article>
  @empty<p>Sin componentes vinculados a este servicio.</p>@endforelse
 </section>
 <section><h2>Repuestos instalados</h2>
  @forelse($parts as $part)
   <article><strong>{{ $part->description ?: $part->code }}</strong>
    <p class="meta">{{ collect([$part->globan, $part->local_part_number, $part->lot_serial_number])->filter()->implode(' · ') }}
     @if(filled($part->quantity)) · Cantidad {{ $part->quantity }} @endif</p>
   </article>
  @empty<p>Sin repuestos vinculados.</p>@endforelse
 </section>
 @if($protocols?->isNotEmpty())
  <section><h2>Protocolos aplicados</h2>
   @foreach($protocols as $protocol)
    <p>{{ $protocol->snapshot['name'] ?? $protocol->snapshot['code'] ?? 'Protocolo' }}
     @if(isset($protocol->snapshot['version'])) · Versión {{ $protocol->snapshot['version'] }} @endif</p>
   @endforeach
  </section>
 @endif
 @if($activities !== null)
 <section><h2>Detalle de actividades ({{ $originalActivities ? count($originalActivities) : $activities->count() }})</h2>
  @if($pendingActivities)<p class="report-note">{{ $pendingActivities }} actividades de Ninox pendientes de vincular.</p>@endif
  @if($originalActivities)
   @include('services::original-activities', ['serviceId' => $record->id, 'originalActivities' => $originalActivities])
  @else
  <div class="report-table-wrap"><table class="report-table">
   <thead><tr><th scope="col">ID</th><th scope="col">Detalle de actividad</th><th scope="col">Resultado</th><th scope="col">Evidencia fotográfica</th></tr></thead>
   <tbody>
   @forelse($activities as $activity)
    <tr>
     <td>{{ $activity->code }}</td>
     <td class="text">
      <strong>{{ $activity->description }}</strong>
      @if($protocols !== null && isset($activity->protocol_snapshot['step_number']))
       <div class="meta">{{ $activity->protocol_snapshot['protocol_name'] ?? 'Protocolo' }} · Paso {{ $activity->protocol_snapshot['step_number'] }}</div>
      @endif
     </td>
     <td class="text">{{ $activity->result ?: 'Sin registrar' }}</td>
     <td>
      @if($activity->photos)
       <div class="photos">
        @foreach(array_values($activity->photos) as $index => $photo)
         @php($photoUrl = route('workflow.photo', [$activity->id, $index]))
         <a href="{{ $photoUrl }}" target="_blank" rel="noopener"><img src="{{ $photoUrl }}" alt="Evidencia {{ $index + 1 }} de {{ $activity->code }}" width="128" height="96" loading="lazy" decoding="async"></a>
        @endforeach
       </div>
      @endif
      @php($extraFiles = collect($activityFiles->get($activity->id, []))->reject(fn ($file) => in_array($file->preview_path, $activity->photos ?? [], true)))
      @include('services::report-photos', ['files' => $extraFiles])
      @if(!$activity->photos && $extraFiles->isEmpty()) — @endif
     </td>
    </tr>
   @empty
    <tr><td colspan="4">Sin actividades vinculadas a este informe.</td></tr>
   @endforelse
   </tbody>
  </table></div>
  @endif
 </section>
 @endif
 <section><h2>Recomendaciones y comentarios</h2>
  @if(filled($record->recommendations))<p class="text">{{ $record->recommendations }}</p>@endif
  @foreach($recommendations as $entry)
   <article><p class="text">{{ $entry->text }}</p>@if($entry->author)<small>{{ $entry->author }}</small>@endif</article>
  @endforeach
  @if(blank($record->recommendations) && $recommendations->isEmpty())<p>Sin recomendaciones registradas.</p>@endif
 </section>
 <section><h2>Firmas de responsabilidad</h2>
  @forelse($signatures as $signature)
   <article><strong>{{ trim(($signature->title ?? '').' '.($signature->name ?? '')) ?: $signature->code }}</strong>
    @if($signature->position)<p>{{ $signature->position }}</p>@endif
    @if($signature->client_comment)<p class="text">{{ $signature->client_comment }}</p>@endif
    @include('services::report-photos', ['files' => $signatureFiles->get($signature->id, [])])
    @if(!$signatureFiles->has($signature->id))<p class="meta">Sin imagen de firma disponible.</p>@endif
   </article>
  @empty<p>Sin firmas vinculadas.</p>@endforelse
 </section>
 @if($documents->isNotEmpty())
  <section><h2>Documentos y firmas de origen</h2><ul>
   @foreach($documents as $document)
    <li>@if($document->status === 'ready')
     <a href="{{ route('services.document', [$record->id, $document->id]) }}" target="_blank" rel="noopener">{{ $document->name }}</a>
     @if($document->kind === 'technician_signature')
      <img class="document-img" src="{{ route('services.document', [$record->id, $document->id]) }}"
       alt="Firma original del técnico" loading="lazy" decoding="async">
     @endif
    @else{{ $document->name }} · {{ $document->status === 'invalid' ? 'Archivo no válido' : 'Pendiente de importación' }}@endif</li>
   @endforeach
  </ul></section>
 @endif
</main>
<script>
 const printButton = document.getElementById('print-report');
 printButton.addEventListener('click', async () => {
     printButton.disabled = true;
     try {
         const images = Array.from(document.querySelectorAll('main img'));
         images.forEach(image => { image.loading = 'eager'; });
         let deadline;
         await Promise.race([
             Promise.allSettled(images.map(image => image.decode())),
             new Promise(resolve => { deadline = setTimeout(resolve, 15000); }),
         ]);
         clearTimeout(deadline);
         window.print();
     } finally {
         printButton.disabled = false;
     }
 });
</script>
</body></html>
