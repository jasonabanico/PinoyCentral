@extends('site.places._layout')
@inject('urls', 'App\Site\Urls')

@section('channel')
<h2>Partners in {{ $place->title }}</h2>
@if ($partners->isEmpty())
    <p class="text-muted">No partners yet.</p>
@else
    <div class="partner-grid">
        @foreach ($partners as $partner)
            <a href="{{ $urls->for($partner) }}" class="partner-card">
                <span class="partner-logo" aria-hidden="true">@if (! empty($partner->metadata['logoUrl']))<img src="{{ $partner->metadata['logoUrl'] }}" alt="" />@else{{ mb_substr($partner->title, 0, 1) }}@endif</span>
                <span class="partner-text">
                    <strong>{{ $partner->title }}</strong>
                    @if ($partner->summary)<span class="text-muted text-sm">{{ $partner->summary }}</span>@endif
                </span>
            </a>
        @endforeach
    </div>
@endif
@endsection
