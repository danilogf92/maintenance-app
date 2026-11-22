<details class="record-editor-section protocol-step" data-protocol-step @if(($expandStep ?? false) || ($first ?? false)) open @endif>
    <summary><span class="protocol-step-number">{{ $step->step_number ?? $step->position ?? '—' }}</span><span><strong>Paso {{ $step->step_number ?? $step->position ?? 'sin número' }}</strong><small>{{ $step->type ?: 'Sin tipo recibido' }}</small></span><span class="protocol-step-file-count">{{ $step->files->count() }} adjuntos</span></summary>
    <div class="protocol-step-content">
        <div class="protocol-step-meta"><span>{{ $step->include_in_report ? 'Incluido en el informe' : 'Instrucción interna' }}</span><span>Ninox HB-{{ $step->source_id }}</span><span>Protocolo de origen: {{ $step->parent_source_id ?? 'sin referencia' }}</span></div>
        @if(!$step->maintenance_protocol_id)<p class="protocol-note protocol-note-warning">Este paso todavía no tiene un protocolo padre vinculado.</p>@endif
        @if($step->range !== null && $step->range !== '')<div class="protocol-step-range"><strong>Rango / valor de referencia</strong><p>{{ $step->range }}</p></div>@endif
        @if(filled($step->source_payload['code'] ?? null))<p class="protocol-note">Código recibido: {{ \App\Modules\MaintenanceProtocols\Queries\ProtocolText::display($step->source_payload['code']) }}</p>@endif
        <h4>Instrucciones completas</h4><div class="protocol-long-text">{{ $step->instruction ?: 'Sin instrucciones recibidas.' }}</div>
        <h4>Texto sugerido para el informe</h4><div class="protocol-long-text">{{ $step->report_text ?: 'Sin texto recibido.' }}</div>
        @if($step->files->isNotEmpty())
            <h4>Archivos de referencia</h4><p class="protocol-note">Guías del procedimiento. Abre cada archivo para verlo completo.</p>
            <div class="protocol-files">
                @foreach($step->files as $file)
                    <a class="protocol-file" href="{{ route('operations.protocol-file', $file) }}" target="_blank" rel="noopener">
                        @if(str_starts_with($file->mime ?? '', 'image/'))<img src="{{ route('operations.protocol-file', $file) }}" alt="{{ $file->name }}" loading="lazy">@else<span class="protocol-file-icon"><x-ui.icon name="file-text" /></span>@endif
                        <strong>{{ $file->name }}</strong><small>{{ str_starts_with($file->mime ?? '', 'image/') ? 'Abrir imagen completa ↗' : 'Abrir documento ↗' }}</small>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</details>
