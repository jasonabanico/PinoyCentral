{{-- Share buttons, on pages everyone can see. "Share" opens the phone's own share sheet where there is one. --}}
@inject('access', 'App\Site\Access')
@inject('urls', 'App\Site\Urls')
@if ($access->canView(null, $item))
    @php($address = url($urls->for($item)))
    <p class="share-row">
        <a class="btn btn-outline btn-sm" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($address) }}" target="_blank" rel="noopener">Share on Facebook</a>
        <button class="btn btn-outline btn-sm" type="button" data-copy="{{ $address }}">Copy link</button>
        <button class="btn btn-outline btn-sm" type="button" data-share="{{ $address }}" hidden>Share…</button>
    </p>
@endif
