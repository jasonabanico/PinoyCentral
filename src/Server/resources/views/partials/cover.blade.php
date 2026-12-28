{{-- An Item's cover photo, at the top of its page. The whole photo shows, so a poster is never cropped. --}}
@if (! empty($item->metadata['imageUrl']))
    <figure class="cover"><img src="{{ $item->metadata['imageUrl'] }}" alt="" /></figure>
@endif
