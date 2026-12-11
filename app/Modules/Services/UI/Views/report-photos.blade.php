@if(count($files))
 <div class="photos">
  @foreach($files as $file)
   <figure>
    <a href="{{ route('services.detail-file', [$record->id, $file->id]) }}" aria-label="Descargar {{ $file->name }}">
     <img src="{{ route('services.detail-file', ['service' => $record->id, 'file' => $file->id, 'inline' => 1]) }}"
      alt="{{ $file->name }}" width="200" height="148" loading="lazy" decoding="async">
    </a>
    <figcaption>{{ $file->name }}</figcaption>
   </figure>
  @endforeach
 </div>
@endif
