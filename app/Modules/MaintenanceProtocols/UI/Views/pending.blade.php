<section class="protocol-pending">
    <div class="protocol-step-heading"><div><h2>Pasos pendientes de relación</h2><p>{{ $pendingSteps->count() }} resultados de {{ $pendingCount }} pasos por revisar.</p></div></div>
    <p class="protocol-note protocol-note-warning">Las instrucciones y los archivos se conservan. Falta encontrar o confirmar el protocolo padre de cada paso.</p>
    @forelse($pendingSteps->groupBy(fn ($step) => $step->parent_source_id ?: 'sin-referencia') as $parentSource=>$steps)
        <section class="protocol-pending-group">
            <h3>{{ $parentSource === 'sin-referencia' ? 'Sin referencia de protocolo' : 'Referencia de protocolo GB-'.$parentSource }} <span>{{ $steps->count() }} pasos</span></h3>
            @foreach($steps as $step)@include('maintenance-protocols::step', ['first' => $loop->first])@endforeach
        </section>
    @empty<p class="protocol-empty">{{ $search !== '' ? 'No hay pasos pendientes que coincidan con la búsqueda.' : 'No hay pasos pendientes.' }}</p>@endforelse
</section>
