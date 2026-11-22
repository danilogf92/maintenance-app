@if($protocolDetails)
    <div class="protocol-record-link"><span>Ninox GB-{{ $protocolDetails->source_id }} · {{ $protocolDetails->steps->count() }} pasos</span><a href="{{ route('operations.protocol-sheet', $protocolDetails) }}" target="_blank" rel="noopener"><x-ui.icon name="file-text" />Abrir ficha completa ↗</a></div>
@endif
