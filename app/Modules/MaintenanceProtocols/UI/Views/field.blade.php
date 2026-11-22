<div class="record-editor-field {{ $width === 'full' ? 'record-editor-field-full' : '' }}">
    <span id="protocol-label-{{ $field }}">{{ $definition['label'] }}</span>
    <div class="protocol-read-value" id="protocol-field-{{ $field }}" aria-labelledby="protocol-label-{{ $field }}">{{ $this->$field !== '' ? $this->$field : 'Sin dato recibido' }}</div>
</div>
