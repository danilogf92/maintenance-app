<section class="dm-panel">
 <h3>Contratos y equipos asociados</h3>
 <p>Importa el número y nombre originales del contrato y sus asociaciones de equipos. El cliente se resuelve por su identificador de origen.</p>
 <ol class="dm-steps">
  <li>La actualización intenta preparar las tablas D y DB desde <code>data/configuracion.ini</code>. Para repetirlo ejecuta <code>data\PrepararContratos.cmd</code>.</li>
  <li>Pulsa <strong>Cargar contratos y equipos</strong>. La carga se ejecuta en cola y conserva los datos originales cifrados.</li>
  <li>En <a href="{{ route('operations.contracts') }}">Contratos</a>, revisa y activa cada contrato. Abre Equipos y cumplimiento para confirmar la cobertura de cada equipo.</li>
 </ol>
 <p class="dm-help">No se convierten duraciones ambiguas en fechas ni se crean visitas automáticamente. Los contratos nuevos quedan inactivos hasta tu revisión.</p>
 @if($contractError)<p class="dm-errors" role="alert">{{ $contractError }}</p>@endif
 @if($contractPrepared)
  <div class="dm-table-wrap"><table class="dm-table"><thead><tr><th>Origen</th><th>Destino</th><th>Preparados</th></tr></thead><tbody>
   @foreach($contractPrepared['tables'] as $entity => $table)<tr><td>{{ $table['source_name'] }}</td><td>{{ \App\Modules\DataManagement\Configuration\Entities::label($entity) }}</td><td>{{ number_format($table['records'], 0, ',', '.') }}</td></tr>@endforeach
  </tbody></table></div>
  @if($canImportContracts)<x-filament::button wire:click="startContractImport" wire:loading.attr="disabled" icon="heroicon-o-arrow-up-tray"
   :disabled="$importRuns->contains(fn ($run) => in_array($run->status, ['queued', 'processing'], true))">Cargar contratos y equipos</x-filament::button>@endif
 @else<p>Todavía no hay un paquete de contratos preparado. Revisa la ruta configurada y el resultado de PrepararContratos.</p>@endif
</section>
