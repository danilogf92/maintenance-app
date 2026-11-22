@if($importedEquipment->isNotEmpty())
<details class="planning-panel" open>
 <summary>Equipos asociados en los datos importados · {{ $importedEquipment->count() }}</summary>
 <p>Estas asociaciones todavía no definen cobertura. Confirma los meses de inicio y fin de cada equipo; después podrás crear su plan.</p>
 @if(!$contract->active)<p role="status">Revisa y activa el contrato desde Datos del contrato para definir sus coberturas.</p>@endif
 <div class="planning-visits">
 @foreach($importedEquipment as $source)
  @php($covered = $source->equipment_id && $coverages->contains('equipment_id', $source->equipment_id))
  <article class="planning-visit" wire:key="imported-equipment-{{ $source->id }}">
   <header><h4>{{ $source->equipment?->name ?? 'Equipo pendiente de resolver' }}</h4>
    <span>Referencia de origen: {{ $source->source_id }}@if($source->equipment) · {{ $source->equipment->code }} · {{ $source->equipment->serial ?: 'Sin serie' }}@endif</span></header>
   @if($covered)<p role="status">Cobertura definida. Consulta sus planes y cumplimiento debajo.</p>
   @else
    @foreach($source->issues ?? [] as $issue)<p>{{ \App\Modules\DataManagement\Configuration\ContractIssues::message($issue) }}</p>@endforeach
    @if($canManage && $contract->active && $source->equipment && !in_array('contract_equipment_client_conflict', $source->issues ?? [], true))
     <button type="button" class="planning-button" wire:click="prepareImportedCoverage({{ $source->id }})" wire:loading.attr="disabled">Definir cobertura de este equipo</button>
    @endif
   @endif
  </article>
 @endforeach
 </div>
</details>
@endif
