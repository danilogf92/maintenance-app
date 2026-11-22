<details class="dm-operation-details"><summary>Ver detalles y errores</summary>
 @php($metricLabels = ['available_documents'=>'Documentos disponibles','missing_documents'=>'Documentos faltantes','invalid_documents'=>'Documentos con integridad incorrecta',
  'included'=>'Archivos incluidos','copied'=>'Archivos copiados','deleted'=>'Archivos borrados','scope'=>'Alcance de la medición',
  'available_detail_files'=>'Adjuntos de actividades/componentes disponibles','pending_detail_files'=>'Adjuntos de actividades/componentes pendientes',
  'available_catalog_images'=>'Imágenes de catálogo disponibles','missing_catalog_images'=>'Imágenes de catálogo faltantes','invalid_catalog_images'=>'Imágenes de catálogo inválidas','registered_protocol_files'=>'Archivos de protocolos registrados','missing_input_files'=>'Referencias de archivos pendientes en el origen',
  'services_linked'=>'Servicios vinculados a tickets','services_already_linked'=>'Servicios ya vinculados','services_without_source_ticket'=>'Servicios sin referencia de ticket','services_pending'=>'Servicios pendientes','link_conflicts'=>'Conflictos servicio-ticket',
  'tickets_linked'=>'Tickets vinculados a equipos','tickets_existing'=>'Tickets ya vinculados','tickets_pending'=>'Tickets pendientes de equipo','tickets_without_reference'=>'Tickets sin referencia de equipo','ticket_conflicts'=>'Tickets con referencias contradictorias',
  'ticket_links_created'=>'Asignaciones de ingenieros creadas','ticket_links_existing'=>'Asignaciones existentes','ticket_links_pending'=>'Asignaciones pendientes','ticket_link_conflicts'=>'Conflictos de asignación','tickets_without_assignment'=>'Tickets sin asignación histórica',
  'service_links_created'=>'Vínculos de ingeniero-servicio creados','service_links_existing'=>'Vínculos de ingeniero-servicio existentes','service_links_pending'=>'Vínculos de ingeniero-servicio pendientes','service_link_conflicts'=>'Conflictos de ingeniero-servicio',
  'equipment_linked'=>'Asignaciones actuales de equipos resueltas','equipment_pending'=>'Asignaciones actuales de equipos pendientes'])
 @if($result['protected_account'])<p>Cuenta protegida: <strong>{{ $result['protected_account'] }}</strong></p>@endif
 <div class="dm-table-wrap"><table class="dm-table"><thead><tr><th>Entidad</th><th>Leídos</th><th>Creados</th><th>Actualizados</th><th>Existentes</th><th>Conflictos</th><th>Rechazados</th><th>Pendientes</th><th>Borrados</th></tr></thead><tbody>
 @foreach($result['entities'] as $entity=>$counts)<tr><td>{{ $result['labels'][$entity] ?? \App\Modules\DataManagement\Configuration\Entities::label($entity) }}</td>
  @foreach(['read','created','updated','existing','conflict','rejected','pending','deleted'] as $key)<td>{{ $counts[$key] ?? 0 }}</td>@endforeach
 </tr>@endforeach
 </tbody></table></div>
 @foreach(['files'=>'Archivos','relations'=>'Relaciones'] as $group=>$label)
  @if($result[$group])<h4>{{ $label }}</h4><dl>@foreach($result[$group] as $key=>$value)@if(is_scalar($value))<div><dt>{{ $metricLabels[$key] ?? $key }}</dt><dd>{{ $value }}</dd></div>@endif @endforeach</dl>@endif
 @endforeach
 @if($result['issues'])<div class="dm-table-wrap"><table class="dm-table"><thead><tr><th>Tipo</th><th>Entidad</th><th>ID de origen</th><th>Campo</th><th>Motivo / acción</th></tr></thead><tbody>
  @foreach($result['issues'] as $issue)<tr><td>{{ ($issue['severity'] ?? '')==='error' ? 'Error' : 'Observación' }}</td><td>{{ $issue['entity'] ?? 'Operación' }}</td><td>{{ $issue['source_id'] ?? '—' }}</td><td>{{ $issue['field'] ?? '—' }}</td><td>{{ $issue['message'] }} <code>{{ $issue['code'] }}</code></td></tr>@endforeach
 </tbody></table></div>@else<p>No se registraron errores u observaciones.</p>@endif
</details>
