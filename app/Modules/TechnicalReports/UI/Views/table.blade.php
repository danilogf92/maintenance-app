<div class="ops-table-wrap min-h-0 min-w-0 flex-1 overflow-auto" style="height:auto!important;min-height:0!important;flex:1 1 0%!important;" x-ref="records"><table class="ops-table"><thead><tr>
@foreach($visibleColumns as $column)
<x-record-editor.column-header :column="$column" :label="$availableColumns[$column] ?? $column"
 :definition="$tableColumns[$column]" :options="$columnOptions[$column] ?? []"
 :filter="$tableFilters[$column] ?? ''" :sort="$tableSort" :direction="$tableDirection" :group="$tableGroup" />
@endforeach
</tr></thead>
@foreach($tableGroups as $group)
<x-record-editor.group-body :group="$group" :column="$tableGroup" :label="$availableColumns[$tableGroup] ?? ''" :span="count($visibleColumns)" :view-id="$currentViewId">
@foreach($group['visibleItems'] as $item)
<tr x-show.important="!grouped || expanded" @if($group['label'] !== null) x-cloak @endif wire:ignore.self wire:key="technical-report-{{ $item->id }}" wire:click="edit({{ $item->id }})" class="ops-record-row cursor-pointer" data-record-id="{{ $item->id }}" :class="{'ops-record-selected': $wire.formOpen && Number($wire.editingId) === {{ $item->id }}}" :aria-selected="$wire.formOpen && Number($wire.editingId) === {{ $item->id }} ? 'true' : 'false'" tabindex="0" @keydown.enter="$wire.edit({{ $item->id }})">
@foreach($visibleColumns as $column)
<td wire:key="cell-{{ $item->id }}-{{ $column }}" data-label="{{ $availableColumns[$column] ?? $column }}">
@switch($column)
@case('title') <strong>{{ $item->title }}</strong> @break
@case('code') {{ $item->code }} @break
@case('service') {{ $item->service?->code ?? '—' }} @break
@case('template') {{ $item->template?->name ?? '—' }} @break
@case('revision') R{{ $item->revision }} · Borrador @break
@case('id') {{ $item->id }} @break
@case('created_at') {{ $item->created_at?->format('d/m/Y H:i') ?? '—' }} @break
@case('updated_at') {{ $item->updated_at?->format('d/m/Y H:i') ?? '—' }} @break
@endswitch
</td>
@endforeach

</tr>
@endforeach
</x-record-editor.group-body>
@endforeach
@if($items->isEmpty())
<tbody><tr><td colspan="{{ count($visibleColumns) }}" class="ops-empty">
 @if(trim($search) !== '' || $tableFilters)
  No hay informes que coincidan con la búsqueda y los filtros.
 @else
  <div class="mx-auto max-w-lg space-y-3 px-4 py-8 whitespace-normal">
   <h2 class="text-lg font-semibold">Todavía no hay informes en esta vista</h2>
   @if($canManage)
    <p>Selecciona un servicio para reunir sus actividades, fotos y protocolos en un informe técnico.</p>
    <button type="button" class="ops-button" wire:click="create" wire:loading.attr="disabled" wire:target="create">
     <x-ui.icon name="plus" /> Crear informe técnico
    </button>
   @endif
   @if(\App\Modules\Workflow\Configuration\Permissions::allows('services'))
    <p><a class="underline" href="{{ route('operations.services') }}">Abrir Servicios</a> para consultar las bitácoras y los documentos históricos.</p>
   @endif
  </div>
 @endif
</td></tr></tbody>
@endif
</table><div class="ops-record-count" data-table-navigation="{{ json_encode($tableNavigation) }}">{{ $items->count() }} registro(s) en esta vista</div></div>
