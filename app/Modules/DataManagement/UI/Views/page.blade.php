<x-filament-panels::page>
 <link rel="stylesheet" href="{{ asset('css/pages/data-management.css') }}?v=11.68.0">
 <div class="dm">
  <div class="dm-intro"><div><span class="admin-eyebrow">INFORMACIÓN Y CONTROL</span><h2>Gestiona tus datos con claridad</h2><p>Importa, consulta el avance y revisa los resultados en un solo lugar.</p></div>
   @if($inventory)<x-filament::button color="gray" icon="heroicon-o-arrow-down-tray" wire:click="downloadReview" wire:loading.attr="disabled">Descargar diagnóstico</x-filament::button>@endif
  </div>
  @if($feedback)<div role="status" class="dm-feedback">{{ $feedback }}</div>@endif
  @if($errors->any())<div role="alert" class="dm-errors"><strong>Revisa lo siguiente:</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
  @include('data-management::operations')
  @include('data-management::updates')
  <details class="dm-panel"><summary>Opciones avanzadas: correspondencias, relaciones y diagnóstico</summary>
  @if(auth()->user()->hasRole('SuperAdmin'))
   <section class="dm-panel"><h3>Cuenta que debe conservarse al borrar</h3>
    <p>{{ $protectedAccount?->email ?? 'Hay varias cuentas SuperAdmin. Selecciona la cuenta Danilo que debe conservarse.' }}</p>
    <label>SuperAdmin protegido<select wire:model="protectedAccountId"><option value="">Selecciona la cuenta</option>@foreach($superAdminOptions as $account)<option value="{{ $account->id }}">{{ $account->name }} · {{ $account->email }}</option>@endforeach</select></label>
    <x-filament::button color="gray" wire:click="saveProtectedAccount" wire:loading.attr="disabled">Guardar cuenta protegida</x-filament::button>
   </section>
  @endif
  <nav class="dm-tabs" aria-label="Gestión de datos">
   @foreach(['overview'=>'Resumen','mappings'=>'Correspondencias y campos','relations'=>'Relaciones implementadas','imports'=>'Carga de datos','diagnostics'=>'Diagnóstico'] as $key=>$label)
    <button type="button" wire:click="selectTab('{{ $key }}')" class="{{ $tab===$key ? 'is-active' : '' }}" aria-current="{{ $tab===$key ? 'page' : 'false' }}">{{ $label }}</button>
   @endforeach
  </nav>
  @if($tab==='overview')@include('data-management::overview')
  @elseif($tab==='mappings')@include('data-management::mappings')
  @elseif($tab==='relations')@include('data-management::relations')
  @elseif($tab==='imports')@include('data-management::imports')
  @else @include('data-management::diagnostics')@endif
  </details>
 </div>
</x-filament-panels::page>
