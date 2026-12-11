<div class="ops-table-wrap min-h-0 min-w-0 flex-1 overflow-auto" style="height:auto!important;min-height:0!important;flex:1 1 0%!important;" x-ref="records"><table class="ops-table protocol-list"><caption class="sr-only">Protocolos de mantenimiento. Abre un registro para consultar todos sus datos.</caption><colgroup>@foreach($visibleColumns as $column)<col style="width:{{ \App\Modules\MaintenanceProtocols\Configuration\TableColumns::width($column) }}">@endforeach</colgroup><thead><tr>
@foreach($visibleColumns as $column)
<x-record-editor.column-header :column="$column" :label="$availableColumns[$column] ?? $column"
 :definition="$tableColumns[$column]" :options="$columnOptions[$column] ?? []"
 :filter="$tableFilters[$column] ?? ''" :sort="$tableSort" :direction="$tableDirection" :group="$tableGroup" />
@endforeach
</tr></thead>
@foreach($tableGroups as $group)
<x-record-editor.group-body :group="$group" :column="$tableGroup" :label="$availableColumns[$tableGroup] ?? ''" :span="count($visibleColumns)" :view-id="$currentViewId">
@foreach($group['visibleItems'] as $item)
<tr x-show.important="!grouped || expanded" @if($group['label'] !== null) x-cloak @endif wire:ignore.self wire:key="protocol-{{ $item->id }}" wire:click="edit({{ $item->id }})" class="ops-record-row cursor-pointer" data-record-id="{{ $item->id }}" :class="{'ops-record-selected': $wire.formOpen && Number($wire.editingId) === {{ $item->id }}}" :aria-selected="$wire.formOpen && Number($wire.editingId) === {{ $item->id }} ? 'true' : 'false'" tabindex="0" @keydown.enter="$wire.edit({{ $item->id }})">
@foreach($visibleColumns as $column)
<td wire:key="cell-{{ $item->id }}-{{ $column }}" data-label="{{ $availableColumns[$column] ?? $column }}">
@if($column==='name')
 <a class="protocol-name" href="{{ route('operations.protocol-sheet', $item) }}" wire:click.stop="edit({{ $item->id }})" @click.stop>{{ $item->name ?? 'Sin nombre recibido' }}</a>
@elseif($column==='status_label')<span class="protocol-state" data-state="{{ $item->is_obsolete === null ? 'review' : ($item->is_obsolete ? 'obsolete' : 'current') }}">{{ $item->status_label }}</span>
@else<span class="protocol-cell-value">{{ \App\Modules\MaintenanceProtocols\Queries\ProtocolText::display($item->$column) }}</span>@endif
</td>
@endforeach

</tr>
@endforeach
</x-record-editor.group-body>
@endforeach
@if($items->isEmpty())<tbody><tr><td colspan="{{ count($visibleColumns) }}" class="ops-empty">No se encontraron registros.</td></tr></tbody>@endif
</table><div class="ops-record-count" data-table-navigation="{{ json_encode($tableNavigation) }}">{{ $items->count() }} registro(s) en esta vista</div></div>
