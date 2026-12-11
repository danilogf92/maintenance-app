<x-record-editor.workspace-navigation :views="$operationViews" :active-id="$currentViewId" :favorite-id="$favoriteViewId">
    <x-slot:search><input type="search" placeholder="Buscar tickets..." aria-label="Buscar tickets..." wire:model.live.debounce.350ms="search"></x-slot:search>
    <x-slot:actions><a href="{{ route('operations.service-desk') }}" class="inline-flex items-center gap-2 px-2 py-2 text-sm font-semibold"><x-ui.icon name="wrench" class="size-4" /> Bandeja de atención</a></x-slot:actions>
    <x-slot:recordNavigation>
        <x-record-editor.record-navigation />
    </x-slot:recordNavigation>
    <x-slot:create>@if($canManage)<button type="button" class="ops-icon-button ops-record-create" wire:click="create" aria-label="Nuevo ticket" title="Nuevo ticket"><x-ui.icon name="plus" /></button>@endif</x-slot:create>
</x-record-editor.workspace-navigation>
