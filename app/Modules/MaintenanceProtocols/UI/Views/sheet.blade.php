<x-layouts.app>
<div class="protocol-sheet"><article class="protocol-document">
    <header class="protocol-document-heading"><div><a class="protocol-back-link" href="{{ route('operations.maintenance_protocols', ['record' => $protocolDetails->id]) }}">← Volver a protocolos</a><span class="protocol-eyebrow">FICHA COMPLETA · SOLO LECTURA</span><h1>{{ $protocolDetails->name ?? 'Sin nombre recibido' }}</h1><p>{{ $protocolDetails->code ?? 'Sin código recibido' }} · Ninox GB-{{ $protocolDetails->source_id }}</p></div><button type="button" class="ops-text-action protocol-print" onclick="document.querySelectorAll('.protocol-document [data-protocol-step]').forEach(step=>step.open=true);window.print()"><x-ui.icon name="printer" />Imprimir ficha</button></header>
    <section class="protocol-document-card"><h2>Datos del protocolo</h2><dl class="protocol-definition-list protocol-general-data">
        @foreach(['code'=>'Código', 'version'=>'Versión', 'type'=>'Tipo', 'model_info'=>'Marca y modelo'] as $field=>$label)
        <div><dt>{{ $label }}</dt><dd>{{ \App\Modules\MaintenanceProtocols\Queries\ProtocolText::display($protocolDetails->$field) }}</dd></div>
        @endforeach
        <div><dt>Estado recibido</dt><dd>{{ $protocolDetails->is_obsolete === null ? 'Por verificar' : ($protocolDetails->is_obsolete ? 'Obsoleto' : 'Vigente') }}</dd></div>
        <div><dt>Pasos vinculados</dt><dd>{{ $protocolDetails->steps->count() }}</dd></div>
        <div><dt>Archivos de referencia</dt><dd>{{ $protocolDetails->steps->sum(fn ($step) => $step->files->count()) }}</dd></div>
        <div class="protocol-data-full"><dt>Descripción completa</dt><dd>{{ \App\Modules\MaintenanceProtocols\Queries\ProtocolText::display($protocolDetails->description) }}</dd></div>
    </dl></section>
    <section class="protocol-document-card">@include('maintenance-protocols::steps', ['fullSheet' => true])</section>
    <section class="protocol-document-card">@include('maintenance-protocols::relations')</section>
</article></div>
</x-layouts.app>
