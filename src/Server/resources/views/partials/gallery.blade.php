{{-- An Item's gallery: tiles that open the large photo over the page (public/js/site.js); without JavaScript they are links. --}}
@php($gallery = \App\Site\Photos::gallery($item->metadata))
@if ($gallery !== [])
    <section class="detail-section" aria-labelledby="galleryHeading">
        <h2 id="galleryHeading">Photos</h2>
        <ul class="gallery" data-gallery>
            @foreach ($gallery as $photo)
                <li><a href="{{ $photo['url'] }}" data-caption="{{ $photo['caption'] }}"><img src="{{ \App\Site\Photos::card($photo['url']) }}" alt="{{ $photo['caption'] !== '' ? $photo['caption'] : 'Photo '.$loop->iteration.' of '.$loop->count }}" loading="lazy" /></a></li>
            @endforeach
        </ul>
    </section>
@endif
