@props(['blockKey', 'shown', 'span', 'collapsible' => false])
<tr wire:key="table-more-{{ $blockKey }}-{{ $shown }}"
    @if($collapsible) x-show.important="!grouped || expanded" @endif
    x-data="{
        observer: null,
        busy: false,
        init() {
            const root = this.$el.closest('.ops-table-wrap');
            if (!root || !('IntersectionObserver' in window)) return;
            this.observer = new IntersectionObserver(entries => {
                if (entries.some(entry => entry.isIntersecting)) this.load();
            }, {root, rootMargin:'0px 0px 240px 0px'});
            this.observer.observe(this.$el);
        },
        destroy() { this.observer?.disconnect(); },
        async load() {
            if (this.busy) return;
            this.busy = true;
            try { await this.$wire.loadTableBlock(@js($blockKey), {{ $shown }}); }
            finally { this.busy = false; }
        }
    }">
    <td colspan="{{ $span }}">
        <button type="button" @click="load()" :disabled="busy" :aria-busy="busy">
            <span x-text="busy ? 'Cargando…' : 'Cargar más registros'">Cargar más registros</span>
        </button>
    </td>
</tr>
