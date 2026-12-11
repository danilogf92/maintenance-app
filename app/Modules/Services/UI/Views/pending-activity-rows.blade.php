@foreach($pendingRows as $row)
 <tr wire:key="pending-lb-{{ $row['id'] }}">
  <td>{{ $row['id'] }}</td>
  <td>{{ is_scalar($row['step']) ? $row['step'] : '—' }}</td>
  <td>Pendiente de vincular</td>
  <td>{{ is_scalar($row['result']) ? $row['result'] : '—' }}</td>
  <td>{{ is_scalar($row['type']) ? $row['type'] : '—' }}</td>
  <td style="min-width:12rem;white-space:pre-wrap">{{ is_scalar($row['description']) ? $row['description'] : 'Sin datos de origen disponibles' }}</td>
  <td>@include('services::activity-thumbnails', ['photos' => $row['files']->get('activity_photo', [])])</td>
  <td style="min-width:10rem;white-space:pre-wrap">{{ is_scalar($row['finding']) ? $row['finding'] : '—' }}</td>
  <td>@include('services::activity-thumbnails', ['photos' => $row['files']->get('issue_photo', [])])</td>
 </tr>
@endforeach
