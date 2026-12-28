{{-- Links to someone's social pages. --}}
@php($links = \App\Site\Social::links($item))
@if ($links !== [])
    <ul class="social-links" aria-label="Social pages">@foreach ($links as $label => $address)<li><a class="btn btn-outline btn-sm" href="{{ $address }}" rel="nofollow noopener" target="_blank">{{ $label }}</a></li>@endforeach</ul>
@endif
