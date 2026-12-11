@php($isRelation = in_array($definition['type'], ['clients', 'institutions']))
@php($disabled = !$canManage)
<div class="record-editor-field {{ $width === 'full' ? 'record-editor-field-full' : '' }}" wire:key="equipment-field-{{ $field }}">
 @php($inputId = 'equipment-field-'.$field)
 @if($definition['type'] !== 'advisor')<label for="{{ $inputId }}">{{ $definition['label'] }}{{ !empty($definition['required']) ? ' *' : '' }}</label>@endif
 @if($isRelation)
  @if($canManage)
   <input type="search" @input.stop @change.stop aria-label="{{ $field === 'client_id' ? 'Buscar cliente propietario' : 'Buscar institución' }}"
    placeholder="Buscar…" wire:model.live.debounce.350ms="{{ $field === 'client_id' ? 'clientSearch' : 'institutionSearch' }}">
  @endif
  <select id="{{ $inputId }}" wire:model="{{ $field }}" @required(!$editingId) @disabled($disabled)>
   <option value="">Seleccionar...</option>
   @foreach($field === 'client_id' ? $clientOptions : $institutionOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
  </select>
 @elseif(in_array($definition['type'], ['brands', 'equipment_models']))
  @if(\App\Modules\Workflow\Configuration\Permissions::allows($definition['type']))
   <select id="{{ $inputId }}" wire:model.live="{{ $field }}" @disabled(!$canManage)><option value="">Sin asignar</option>
   @foreach($field === 'brand_id' ? $brandOptions : $modelOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
   </select>
  @else<p class="record-editor-hint">La relación se conserva según tus permisos.</p>@endif
  @if($field === 'brand_id')
   @if(\App\Modules\Workflow\Configuration\Permissions::allows('manufacturers'))<small class="record-editor-hint">Fabricante: {{ $manufacturerName ?: 'Pendiente de asignar en Marcas' }}</small>@endif
   @if($canManage)<input type="search" @input.stop @change.stop aria-label="Buscar marca o modelo" placeholder="Buscar en los catálogos…" wire:model.live.debounce.350ms="catalogSearch">@endif
  @endif
 @elseif($definition['type'] === 'ninox_advisor')
  @php($advisorRef = \App\Modules\DataManagement\Support\HistoryValue::single($receivedDetails['source']['sales_advisor'] ?? null))
  @php($defaultAdvisor = $equipmentAdvisor ?? ($ninoxAdvisorOptions[$advisorRef] ?? null))
  <select id="{{ $inputId }}" wire:model="ninox_advisor_override" @disabled($disabled)>
   <option value="">{{ $defaultAdvisor ? 'Automático · '.$defaultAdvisor : 'Automático · Sin asignar' }}</option>
   @foreach($ninoxAdvisorOptions as $id => $advisorName)<option value="{{ $id }}">{{ $advisorName }}</option>@endforeach
  </select>
  @if(!$defaultAdvisor && $advisorRef && !$ninox_advisor_override)
   <small class="record-editor-hint">Referencia Ninox {{ $advisorRef }}</small>
  @endif
 @elseif($definition['type'] === 'advisor')
  <details @if($errors->has($field)) open @endif>
   <summary style="cursor:pointer">Vincular cuenta local</summary>
   <input type="search" aria-label="Buscar asesor comercial" placeholder="Buscar asesor…" @input.stop @change.stop wire:model.live.debounce.350ms="advisorSearch">
   <select id="{{ $inputId }}" aria-label="Cuenta local del asesor" wire:model="sales_advisor_id" @disabled($disabled)>
    <option value="">Sin cuenta vinculada</option>
    @foreach($advisorOptions as $id => $advisorName)<option value="{{ $id }}">{{ $advisorName }}</option>@endforeach
   </select>
  </details>
 @elseif($definition['type'] === 'principal')
  <select id="{{ $inputId }}" wire:model="principal_component_id" @disabled($disabled)>
   <option value="">{{ $principalComponents->count() === 1 && !$principal_component_id ? 'Automático · '.$principalComponents->first()->name : 'Automático' }}</option>
   @foreach($components as $component)<option value="{{ $component->id }}">{{ $component->name }}{{ $component->source_id ? ' · Ninox '.$component->source_id : '' }}</option>@endforeach
  </select>
 @elseif($definition['type'] === 'status')
  <select id="{{ $inputId }}" wire:model="status" required @disabled($disabled)>
   @foreach(\App\Modules\Equipment\Configuration\Fields::statuses() as $value => $label)
    <option value="{{ $value }}">{{ $value === 'unknown' && filled($principalStatus) ? 'Automático · '.$principalStatus : $label }}</option>
   @endforeach
  </select>
  @if(filled($principalStatus) && $status !== 'unknown')<small class="record-editor-hint">Estado del componente principal: {{ $principalStatus }}</small>@endif
 @else
  <input id="{{ $inputId }}" type="text" wire:model="{{ $field }}" maxlength="{{ $definition['max'] }}" @required($definition['required'] ?? false) @disabled($disabled)>
 @endif
 @error($field)<small role="alert">{{ $message }}</small>@enderror
</div>
