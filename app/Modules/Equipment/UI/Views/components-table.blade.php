@php
 $sourceIds = \App\Modules\DataManagement\Support\HistoryValue::references($receivedDetails['source']['equipment_components'] ?? null);
 $pendingIds = array_diff($sourceIds ?? [], $components->pluck('source_id')->filter()->all());
 $columns = \App\Modules\Equipment\Models\EquipmentComponent::TABLE_COLUMNS;
@endphp
<section class="record-editor-section" style="min-width:0">
 <div class="equipment-components-heading">
  <h3 id="equipment-components-title">Componentes del equipo ({{ $components->count() }})</h3>
  <a class="equipment-components-excel" href="{{ route('equipment.components-excel', ['equipment' => $editingId]) }}"
   title="Exportar a Excel" aria-label="Exportar componentes a Excel">
   <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
    <path d="M10 3h9a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-9zM13 8h5m-5 4h5m-5 4h5" stroke-linejoin="round"/>
    <rect x="2" y="6" width="10" height="12" rx="2" fill="currentColor" stroke="none"/>
    <path d="m5.2 9.2 3.6 5.6m0-5.6-3.6 5.6" stroke="white" stroke-linecap="round"/>
   </svg>
  </a>
 </div>
 @if($pendingIds)
  <p class="record-editor-hint" role="status">
   {{ count($pendingIds) }} referencias de Ninox pendientes. Revisa el resultado de <strong>Importar equipos e historiales</strong> en Gestión de datos.
  </p>
 @endif
 <div class="equipment-components-table-region" role="region" aria-labelledby="equipment-components-title">
  <div class="ops-table-wrap equipment-components-scroll">
   <table class="ops-table equipment-components-table" aria-labelledby="equipment-components-title">
    <thead><tr>
     @foreach($columns as $label)<th scope="col">{{ $label }}</th>@endforeach
    </tr></thead>
    <tbody>
     @forelse($visibleComponents as $component)
      @php($data = $component->import_payload ?? [])
      @php($values = $component->tableValues())
      <tr class="ops-record-row" wire:key="equipment-component-summary-{{ $component->id }}">
       @foreach($columns as $index => $label)
        <td data-label="{{ $label }}">
         <div class="equipment-components-cell">
          @if($index === 2)
           <strong>{{ $values[$index] }}</strong>
           @if($values[$index] !== $component->name)<span>{{ $component->name }}</span>@endif
           @if($data)
            <details><summary>Ver detalles</summary>
             <x-record-editor.source-details>
              @foreach(\App\Modules\Equipment\Configuration\ComponentFields::LABELS as $field => $fieldLabel)
               <div><dt>{{ $fieldLabel }}</dt><dd>{{ \App\Modules\Equipment\Configuration\ReceivedFields::display($data[$field] ?? null) }}</dd></div>
              @endforeach
             </x-record-editor.source-details>
            </details>
           @endif
          @elseif($index === 6)
           @forelse($component->import_photos ?? [] as $hash => $photo)
            @php($url = route('equipment.component-photo', [$component, $hash]))
            <a href="{{ $url }}" target="_blank" rel="noopener" class="equipment-components-photo"><img src="{{ $url }}" width="48" height="36" loading="lazy" decoding="async" alt="{{ $photo['name'] }}"></a>
           @empty
            —
           @endforelse
          @else
           {{ $values[$index] !== null && $values[$index] !== '' ? $values[$index] : '—' }}
          @endif
         </div>
        </td>
       @endforeach
      </tr>
     @empty
      <tr><td colspan="7">Sin componentes vinculados.</td></tr>
     @endforelse
     @if($visibleComponents->count() < $components->count())
      <x-record-editor.load-table-block :block-key="$componentBlockKey" :shown="$visibleComponents->count()" :span="count($columns)" />
     @endif
    </tbody>
   </table>
  </div>
 </div>
</section>

@once
<style>
.equipment-components-heading{display:flex;align-items:center;justify-content:space-between;gap:.5rem}
.equipment-components-heading h3{margin:0}
.equipment-components-excel{display:grid;place-items:center;flex:none;width:2.75rem;height:2.75rem;color:#157347;border-radius:.375rem}
.equipment-components-excel:hover,.equipment-components-excel:focus-visible{background:#dcfce7}
.equipment-components-table-region{container-type:inline-size}
.equipment-components-scroll.ops-table-wrap{height:auto!important;flex:none!important;overflow:visible!important}
.equipment-components-table.ops-table{display:block;width:100%;min-width:0}
.equipment-components-table thead{position:absolute;width:1px;height:1px;clip-path:inset(50%);overflow:hidden}
.equipment-components-table tbody,.equipment-components-table tr{display:block;width:100%}
.equipment-components-table tr{padding:.45rem 0}
.equipment-components-table td[data-label]{display:grid;grid-template-columns:minmax(6.75rem,38%) minmax(0,1fr);gap:.5rem;min-width:0!important;width:auto!important;padding:.35rem .65rem;border:0;text-align:left;white-space:normal;overflow-wrap:anywhere}
.equipment-components-table td[data-label]::before{display:block;content:attr(data-label);font-size:.75rem;font-weight:600}
.equipment-components-table td[colspan]{display:block;padding:.75rem;white-space:normal}
.equipment-components-cell>strong,.equipment-components-cell>span{display:block}
.equipment-components-cell summary{cursor:pointer;font-size:.75rem}
.equipment-components-photo{display:inline-block;margin:.125rem}
.equipment-components-photo img{width:48px;height:36px;object-fit:contain;border-radius:.25rem}
@container (min-width: 48rem) {
 .equipment-components-scroll.ops-table-wrap{max-height:28rem;overflow:auto!important}
 .equipment-components-table.ops-table{display:table;table-layout:fixed}
 .equipment-components-table thead{position:static;display:table-header-group;width:auto;height:auto;clip-path:none;overflow:visible}
 .equipment-components-table tbody{display:table-row-group}
 .equipment-components-table tr{display:table-row;padding:0}
 .equipment-components-table td[data-label],.equipment-components-table td[colspan]{display:table-cell;padding:.45rem .55rem;vertical-align:middle}
 .equipment-components-table td[data-label]::before{display:none}
 .equipment-components-table th{white-space:normal}
 .equipment-components-table th:nth-child(2),.equipment-components-table th:nth-child(6){width:12%}
 .equipment-components-table th:nth-child(3),.equipment-components-table th:nth-child(4){width:23%}
 .equipment-components-table th:nth-child(5){width:15%}
 .equipment-components-table th:first-child,.equipment-components-table th:last-child{width:7.5%!important;min-width:0!important}
 .equipment-components-excel{width:2rem;height:2rem}
}
</style>
@endonce
