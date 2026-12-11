@if($editingId)
 @include('equipment::components-table')
@endif

<section class="record-editor-section">
 <h3>Mantenimiento</h3>
 <x-record-editor.source-details>
  @foreach(\App\Modules\Equipment\Configuration\ReceivedFields::groups()['Mantenimiento'] as $field => $label)
   <div><dt>{{ $label }}</dt><dd>{{ \App\Modules\Equipment\Configuration\ReceivedFields::display($receivedDetails['source'][$field] ?? null) }}</dd></div>
  @endforeach
 </x-record-editor.source-details>
</section>
