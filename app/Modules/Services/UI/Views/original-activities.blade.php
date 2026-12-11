<p>Actividades del informe original de Ninox · {{ count($originalActivities) }} registros</p>
<div style="overflow-x:auto">
 <table class="record-related-table" style="width:100%;border-collapse:collapse;text-align:left">
  <thead><tr><th scope="col">ID</th><th scope="col">Detalle de actividad</th><th scope="col">Resultado</th><th scope="col">Evidencia fotográfica</th></tr></thead>
  <tbody>
   @foreach($originalActivities as $entry)
    <tr style="border-top:1px solid #dfe9eb">
     <td style="padding:.65rem;vertical-align:top">{{ $entry['number'] }}</td>
     <td style="padding:.65rem;white-space:pre-wrap;vertical-align:top">{{ $entry['description'] }}</td>
     <td style="padding:.65rem;vertical-align:top">{{ $entry['result'] }}</td>
     <td style="padding:.65rem">
      @if($entry['photo'])
       @php($url = route('services.original-evidence', [$serviceId, $entry['number']]))
       <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="Evidencia de actividad {{ $entry['number'] }}" width="180" height="125" loading="lazy" style="object-fit:contain"></a>
      @else — @endif
     </td>
    </tr>
   @endforeach
  </tbody>
 </table>
</div>
