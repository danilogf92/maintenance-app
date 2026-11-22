<x-record-editor.workspace-navigation :views="$operationViews" :active-id="$currentViewId" :favorite-id="$favoriteViewId">
    <x-slot:search><input type="search" placeholder="Buscar nombre, código o instrucciones…" aria-label="Buscar protocolos de mantenimiento" wire:model.live.debounce.350ms="search"></x-slot:search>
    <x-slot:actions>
        @unless($showPending)<button type="button" wire:click="showAllColumns" class="ops-text-action"><x-ui.icon name="table" />Todas las columnas</button>@endunless
        <button type="button" wire:click="togglePending" class="ops-text-action {{ $showPending ? 'is-active' : '' }}" aria-pressed="{{ $showPending ? 'true' : 'false' }}">
            <x-ui.icon name="activity" /><span>{{ $showPending ? 'Volver a protocolos' : 'Pasos por revisar' }}</span><span class="ops-action-count">{{ $pendingCount }}</span>
        </button>
    </x-slot:actions>
    <x-slot:recordNavigation>
        @if($showPending)
            <span class="ops-navigation-note">Revisión de pasos</span>
        @else
            <x-record-editor.record-navigation />
        @endif
    </x-slot:recordNavigation>
</x-record-editor.workspace-navigation>
