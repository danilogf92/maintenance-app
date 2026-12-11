<div>
 @include('equipment::assignment-history')

 <section class="record-editor-section">
  <h3>Componentes</h3>
  @php($pendingComponents = array_diff(\App\Modules\DataManagement\Support\HistoryValue::references($source['equipment_components'] ?? null) ?? [], $components->pluck('source_id')->filter()->all()))
  @forelse($components as $component)
   <p>{{ $component->name }} @if($component->serial) · Serie {{ $component->serial }} @endif @if($component->source_id) · Ninox {{ $component->source_id }} @endif</p>
  @empty
   <p class="record-editor-hint">Sin componentes registrados.</p>
  @endforelse
  @if($pendingComponents)<p class="record-editor-hint">Referencias por conciliar {{ implode(', ', $pendingComponents) }}</p>@endif
  @if($canManageRelations)
   <div class="record-editor-field-grid">
    <label class="record-editor-field">Nombre del componente <input type="text" wire:model="componentName" maxlength="160"></label>
    <label class="record-editor-field">Serie <input type="text" wire:model="componentSerial" maxlength="100"></label>
    @if($pendingComponents)
     <label class="record-editor-field">Referencia Ninox <select wire:model="componentSource"><option value="">Sin referencia</option>
      @foreach($pendingComponents as $id)<option value="{{ $id }}">{{ $id }}</option>@endforeach
     </select></label>
    @endif
   </div>
   @foreach(['componentName', 'componentSerial', 'componentSource'] as $field)
    @error($field)<p role="alert">{{ $message }}</p>@enderror
   @endforeach
   <button type="button" class="page-button" wire:click="addComponent" wire:loading.attr="disabled" wire:target="addComponent">Agregar componente</button>
  @endif
 </section>

 @if($canViewContacts)
  <section class="record-editor-section">
   <h3>Contactos relacionados</h3>
   @php($pendingContacts = array_diff(\App\Modules\DataManagement\Support\HistoryValue::references($source['conctacts_users'] ?? null) ?? [], $contacts->pluck('pivot.source_id')->filter()->all()))
   @forelse($contacts as $contact)
    <p>{{ $contact->name }} @if($contact->pivot->source_id) · Ninox {{ $contact->pivot->source_id }} @endif @unless($contact->active) · Inactivo @endunless</p>
   @empty
    <p class="record-editor-hint">Sin contactos vinculados.</p>
   @endforelse
   @if($pendingContacts)<p class="record-editor-hint">Referencias por conciliar {{ implode(', ', $pendingContacts) }}</p>@endif
   @if($canManageRelations)
    <div class="record-editor-field-grid">
     <label class="record-editor-field">Buscar contacto <input type="search" wire:model.live.debounce.350ms="contactSearch"></label>
     <label class="record-editor-field">Contacto <select wire:model="contactId"><option value="">Selecciona un contacto</option>
      @foreach($contactOptions as $contact)<option value="{{ $contact->id }}">{{ $contact->name }}</option>@endforeach
     </select></label>
     @if($pendingContacts)
      <label class="record-editor-field">Referencia Ninox <select wire:model="contactSource"><option value="">Sin referencia</option>
       @foreach($pendingContacts as $id)<option value="{{ $id }}">{{ $id }}</option>@endforeach
      </select></label>
     @endif
    </div>
    @foreach(['contactId', 'contactSource'] as $field)
     @error($field)<p role="alert">{{ $message }}</p>@enderror
    @endforeach
    <button type="button" class="page-button" wire:click="linkContact" wire:loading.attr="disabled" wire:target="linkContact">Vincular contacto</button>
   @endif
  </section>
 @endif

 <section class="record-editor-section">
  <h3>Asesor comercial</h3>
  <p>{{ $advisor?->name ?? 'Sin asignar' }} @if($advisor && !$advisor->is_active) · Inactivo @endif</p>
  @if(!empty($source['sales_advisor']))
   <p class="record-editor-hint">Referencia original de Ninox {{ \App\Modules\Equipment\Configuration\ReceivedFields::display($source['sales_advisor']) }}</p>
  @endif
  @if($canManageRelations)
   <div class="record-editor-field-grid">
    <label class="record-editor-field">Buscar usuario activo <input type="search" wire:model.live.debounce.350ms="advisorSearch"></label>
    <label class="record-editor-field">Asesor comercial <select wire:model.live="advisorId"><option value="">Sin asignar</option>
     @foreach($advisorOptions as $user)<option value="{{ $user->id }}">{{ $user->name }} · {{ $user->id }}</option>@endforeach
    </select></label>
   </div>
   @error('advisorId')<p role="alert">{{ $message }}</p>@enderror
   <button type="button" class="page-button" wire:click="assignAdvisor" wire:loading.attr="disabled" wire:target="assignAdvisor">Guardar asesor</button>
  @endif
 </section>

 <section class="record-editor-section">
  <h3>Parámetros de empresa</h3>
  <p>Empresa que presta el servicio: {{ $company ?? 'Pendiente de configurar en Administración' }}</p>
  @if(!empty($source['company_id']))
   <p class="record-editor-hint">Referencia original de Ninox {{ \App\Modules\Equipment\Configuration\ReceivedFields::display($source['company_id']) }}</p>
  @endif
 </section>
</div>
