@if($protocolDetails)
<div class="protocol-step-list" x-data="{stepSearch:''}">
    <div class="protocol-step-heading"><div><h2>Pasos e instrucciones</h2><p>{{ $protocolDetails->steps->count() }} pasos, en el orden recibido.</p></div>
        <div class="protocol-step-controls"><button type="button" @click="$el.closest('.protocol-step-list').querySelectorAll('[data-protocol-step]').forEach(step=>step.open=true)">Expandir todos</button><button type="button" @click="$el.closest('.protocol-step-list').querySelectorAll('[data-protocol-step]').forEach(step=>step.open=false)">Contraer todos</button></div>
    </div>
    <label class="protocol-step-search"><span>Buscar dentro de los pasos</span><input type="search" x-model="stepSearch" placeholder="Instrucción, rango o texto del informe…"></label>
    @forelse($protocolDetails->steps as $step)
        <div x-show="!stepSearch || $el.textContent.toLocaleLowerCase('es').includes(stepSearch.toLocaleLowerCase('es'))">@include('maintenance-protocols::step', ['first' => $loop->first, 'expandStep' => $fullSheet ?? false])</div>
    @empty<p class="protocol-note">No hay pasos vinculados a este protocolo.</p>@endforelse
</div>
@endif
