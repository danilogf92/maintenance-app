@props(['group', 'column', 'label', 'span', 'viewId'])
<tbody wire:key="table-group-{{ $viewId }}-{{ md5($column.'|'.$group['key']) }}"
 x-data="{expanded:false,grouped:@js($group['label'] !== null),
 init(){this.$watch('$wire.editingId',()=>this.reveal());this.$watch('$wire.formOpen',()=>this.reveal())},
 reveal(id=this.$wire.editingId){if(this.$wire.formOpen && this.$el.querySelector('[data-record-id=&quot;'+Number(id)+'&quot;]')) this.expanded=true}}"
 @table-groups-toggle.window="expanded=$event.detail.open"
 @table-record-reveal="reveal($event.detail.id)">
 @if($group['label'] !== null)
 <tr class="ops-group-heading"><td colspan="{{ $span }}">
  <button type="button" class="ops-group-toggle" @click="expanded=!expanded" :aria-expanded="expanded">
   <x-ui.icon name="chevron-right" class="ops-group-chevron" x-bind:class="{'is-open':expanded}" />
   <span class="ops-group-label">{{ $group['label'] }}</span>
   <span class="ops-group-count">{{ $group['total'] }} registros</span>
   <span class="ops-group-column">{{ $label }}</span>
  </button>
 </td></tr>
 @endif
 {{ $slot }}
 @if($group['visibleItems']->count() < $group['total'])
  <x-record-editor.load-table-block :block-key="$group['blockKey']" :shown="$group['visibleItems']->count()" :span="$span" collapsible />
 @endif
</tbody>
