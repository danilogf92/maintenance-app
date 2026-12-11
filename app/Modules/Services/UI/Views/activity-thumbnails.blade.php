@forelse($photos as $file)
 @php($url = route('services.detail-file', ['service' => $serviceId, 'file' => $file->id, 'inline' => 1]))
 <a href="{{ $url }}" target="_blank" rel="noopener">
  <img src="{{ $url }}" alt="{{ $file->name }}" width="62" height="48" loading="lazy" decoding="async" style="object-fit:contain">
 </a>
@empty
 —
@endforelse
