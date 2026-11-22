<section class="dm-panel">
 <h3>Pendientes en la base de datos</h3>
 <p>Estas cantidades corresponden al estado actual. Una carpeta detectada o preparada todavía no equivale a una carga aplicada.</p>
 <div class="dm-table-wrap"><table class="dm-table">
  <thead><tr><th>Revisión</th><th>Pendientes</th><th>Siguiente acción</th></tr></thead>
  <tbody>@foreach($readiness as $item)<tr><td>{{ $item['label'] }}</td><td>{{ $item['count'] === null ? 'Por validar' : number_format($item['count'], 0, ',', '.') }}</td><td>{{ $item['next'] }}</td></tr>@endforeach</tbody>
 </table></div>
 <button type="button" class="dm-link" wire:click="$refresh" wire:loading.attr="disabled">Actualizar estado</button>
</section>
