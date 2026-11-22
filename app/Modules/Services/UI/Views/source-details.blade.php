<div>
 @php($fileKinds = ['activity_photo'=>'Foto de actividad','issue_photo'=>'Foto de hallazgo','image'=>'Imagen de componente'])
 <h3>Componentes de esta atención</h3>
 <div style="overflow:auto"><table class="record-related-table"><thead><tr><th>Código</th><th>Componente / descripción</th><th>Serie</th><th>Estado</th><th>Cantidad</th></tr></thead><tbody>
 @forelse($components as $component)
  <tr><td>{{ $component->code }}</td><td>{{ $component->component_type }}<br>{{ $component->description }}
    <details><summary>Ver identificación adicional</summary><dl>
     @foreach(['Activo fijo'=>$component->fixed_asset_id,'Número de parte'=>$component->part_number,'Parte local'=>$component->local_part_number,'Descripción de importación'=>$component->importation_description,'SAP'=>$component->sap,'Principal (dato recibido)'=>$component->principal_item] as $label=>$value)
      @if($value!==null && $value!=='')<dt>{{ $label }}</dt><dd>{{ $value }}</dd>@endif
     @endforeach
    </dl></details></td><td>{{ $component->serial_number }}</td><td>{{ $component->state }}</td><td>{{ $component->quantity }}</td></tr>
 @empty<tr><td colspan="5">No hay componentes importados para esta atención.</td></tr>@endforelse
 </tbody></table></div>
 <h3 style="margin-top:20px">Recomendaciones recibidas</h3>
 @forelse($recommendations as $recommendation)
  <article style="margin:12px 0"><p style="white-space:pre-wrap">{{ $recommendation->text === null || $recommendation->text === '' ? 'Sin texto recibido' : $recommendation->text }}</p><small>{{ $recommendation->code }} @if($recommendation->author) · Autor: {{ $recommendation->author }} @endif</small></article>
 @empty<p>No hay recomendaciones importadas para esta atención.</p>@endforelse
 <h3 style="margin-top:20px">Adjuntos originales de actividades y componentes</h3>
 <ul>@forelse($files as $file)
  <li>{{ $fileKinds[$file->kind] ?? 'Adjunto' }} · @if($file->status==='ready')<a href="{{ route('services.detail-file', ['service'=>$serviceId,'file'=>$file->id]) }}">{{ $file->name }}</a>@else {{ $file->name }} · {{ $file->status==='invalid' ? 'Archivo no válido' : 'Pendiente' }} @endif</li>
 @empty<li>No hay adjuntos registrados.</li>@endforelse</ul>
 <p class="record-editor-hint">Los originales se conservan separados de sus vistas previas. Las fotografías de actividades se consultan también en su ficha.</p>
</div>
