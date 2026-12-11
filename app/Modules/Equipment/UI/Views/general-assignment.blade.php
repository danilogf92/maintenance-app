@if($editingId && !$canManage)
 @php
  $source = $receivedDetails['source'] ?? [];
  $advisor = $source['sales_advisor'] ?? null;
  $sourceAdvisorName = $source['sales_advisor_name'] ?? (is_array($advisor) ? ($advisor['name'] ?? null) : null);
  $advisorReference = \App\Modules\DataManagement\Support\HistoryValue::single($advisor);
  $advisorLabel = $ninoxAdvisorOptions[$ninox_advisor_override] ?? $equipmentAdvisor
    ?? $ninoxAdvisorOptions[$advisorReference] ?? (is_string($sourceAdvisorName) ? trim($sourceAdvisorName) : '');
  $stateLabel = $status === 'unknown' && ($receivedDetails || $principalComponents->isNotEmpty())
    ? (filled($principalStatus) ? $principalStatus : 'Por verificar')
    : (\App\Modules\Equipment\Configuration\Fields::statuses()[$status] ?? $status);
 @endphp
 <section class="equipment-overview" aria-label="Ficha del equipo">
  @unless($canManage)
   <header class="equipment-overview-header">
    <div><h3>{{ $name }}</h3><p>{{ $code }}</p></div>
    <span class="equipment-overview-status" @if(mb_strtolower(trim($stateLabel)) === 'operativo') data-operational @endif>{{ $stateLabel }}</span>
   </header>
  @endunless
  <dl class="equipment-overview-grid">
   @unless($canManage)
    @if(\App\Modules\Workflow\Configuration\Permissions::allows('brands'))
     <div><dt>Marca</dt><dd>{{ $brandOptions[$brand_id] ?? '—' }}</dd></div>
    @endif
    @if(\App\Modules\Workflow\Configuration\Permissions::allows('equipment_models'))
     <div><dt>Modelo</dt><dd>{{ $modelOptions[$equipment_model_id] ?? '—' }}</dd></div>
    @endif
    <div><dt>Serie</dt><dd>{{ $serial ?: '—' }}</dd></div>
    @if($principalComponents->count() === 1)
     <div><dt>Componente principal</dt><dd>Ninox {{ $principalComponents->first()->source_id }}</dd></div>
    @elseif($principalComponents->count() > 1)
     <div><dt>Componente principal</dt><dd>Varias referencias marcadas</dd></div>
    @endif
   @endunless
   <div><dt>Asesor comercial</dt><dd>{{ $advisorLabel ?: (filled($advisor) ? 'Identidad pendiente' : 'Sin asignar') }}</dd>
    @if(!$advisorLabel && $advisorReference)<small>Referencia Ninox {{ $advisorReference }}</small>@endif
   </div>
  </dl>
 </section>
@endif

@once
<style>
.equipment-overview{border:1px solid #dbe3ed;background:#fff;color:#172b3a;border-radius:.75rem;overflow:hidden}
.equipment-overview-header{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:.75rem;padding:1.1rem 1.25rem;border-bottom:1px solid #dbe3ed}
.equipment-overview-header h3{font-size:1.3rem;line-height:1.25;font-weight:700;margin:0;overflow-wrap:anywhere}
.equipment-overview-header p,.equipment-overview-grid dt,.equipment-overview-grid small{font-size:.8rem;color:#52667c;margin:.25rem 0 0}
.equipment-overview-status{display:inline-flex;border-radius:999px;padding:.25rem .65rem;background:#eef2f7;color:#334155;font-size:.8rem;font-weight:600}
.equipment-overview-status[data-operational]{background:#e5f5ed;color:#146044}
.equipment-overview-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:1rem;margin:0;padding:1.1rem 1.25rem}
.equipment-overview-grid dd{font-weight:600;margin:.2rem 0 0;overflow-wrap:anywhere}
.dark .equipment-overview{background:#0f172a;color:#f1f5f9;border-color:#334155}
.dark .equipment-overview-header{border-color:#334155}
.dark .equipment-overview-header p,.dark .equipment-overview-grid dt,.dark .equipment-overview-grid small{color:#b5c4d5}
.dark .equipment-overview-status{background:#29384a;color:#e2e8f0}
.dark .equipment-overview-status[data-operational]{background:#103729;color:#bce8d0}
@container record-editor-content (min-width:36rem){.equipment-overview-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endonce
