@props(['id', 'label', 'icon' => 'archive', 'active' => false])
<details class="sidebar-group {{ $active ? 'is-current-group' : '' }}" @if($active) open @endif
 x-data="{expanded:@js((bool)$active)}" :open="expanded"
 @operations-group-open.window="if($event.detail.id!==@js($id))expanded=false">
 <summary class="nav-item sidebar-group-toggle" @click.prevent="if(collapsed && !mobileOpen){collapsed=false;saveCollapse();expanded=true}else{expanded=!expanded} if(expanded)$dispatch('operations-group-open',{id:@js($id)})"
  :aria-expanded="expanded" aria-controls="{{ $id }}-items"
  :title="(expanded?'Contraer: ':'Expandir: ')+@js($label)">
  <span class="nav-icon"><x-ui.icon :name="$icon" class="h-5 w-5" /></span>
  <span class="sidebar-label sidebar-group-label" x-show="!collapsed || mobileOpen">{{ $label }}</span>
  <span class="sidebar-label sidebar-group-chevron" x-show="!collapsed || mobileOpen" aria-hidden="true"><x-ui.icon name="chevron-right" /></span>
 </summary>
 <div id="{{ $id }}-items" class="sidebar-group-items">{{ $slot }}</div>
</details>
