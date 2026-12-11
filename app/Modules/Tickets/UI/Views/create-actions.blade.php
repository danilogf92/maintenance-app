<details class="record-editor-section" @if($errors->hasAny(['origin', 'requester_contact_id', 'reported_by', 'status', 'opened_at'])) open @endif>
 <summary style="cursor:pointer;font-weight:600">Más opciones</summary>
 <div class="record-editor-field-grid" style="margin-top:.75rem">
  @foreach(['origin', 'requester_contact_id', 'reported_by', 'status', 'opened_at'] as $field)
   @include('tickets::field', ['definition' => $editorFields[$field], 'width' => 'auto'])
  @endforeach
 </div>
</details>
<div class="flex flex-wrap items-center justify-end gap-2">
 <button type="submit" class="ops-primary" :disabled="saveBusy">
  <span x-show="!saveBusy">Crear ticket</span>
  <span x-show="saveBusy" x-cloak>Creando…</span>
 </button>
</div>
