@if($protocolDetails)
<section class="record-editor-section protocol-relations"><h3>Relaciones recibidas</h3>
    <dl class="protocol-definition-list">
        <div><dt>Marca y modelo informativo</dt><dd>{{ \App\Modules\MaintenanceProtocols\Queries\ProtocolText::display($protocolDetails->model_info) }}</dd></div>
        <div><dt>Selección de modelo recibida</dt><dd>{{ \App\Modules\MaintenanceProtocols\Queries\ProtocolText::display($protocolDetails->source_payload['model_options'] ?? null) }}</dd></div>
        <div><dt>Sistema o componente</dt><dd>{{ \App\Modules\MaintenanceProtocols\Queries\ProtocolText::display($protocolDetails->source_payload['component_specification_or_system'] ?? null) }}</dd></div>
        <div><dt>Referencias de componentes</dt><dd>{{ \App\Modules\MaintenanceProtocols\Queries\ProtocolText::display($protocolDetails->source_payload['components'] ?? []) }}</dd></div>
        <div><dt>Edición permitida en origen</dt><dd>{{ \App\Modules\MaintenanceProtocols\Queries\ProtocolText::display($protocolDetails->source_payload['is_possible_edit'] ?? null) }}</dd></div>
        <div><dt>Empresa de origen</dt><dd>{{ \App\Modules\MaintenanceProtocols\Queries\ProtocolText::display($protocolDetails->source_payload['company_id'] ?? null) }}</dd></div>
    </dl>
    <p class="protocol-note">Son datos recibidos de Ninox. El texto de marca y modelo no confirma una asociación con el catálogo; las referencias de componentes deben verificarse.</p>
</section>
@endif
