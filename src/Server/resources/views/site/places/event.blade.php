@extends('layouts.site', ['title' => $event->title, 'description' => $event->summary])
@inject('urls', 'App\Site\Urls')
@php($m = $event->metadata)
@php($start = \App\Site\Calendar::startOf($event))

@section('content')
@include('partials.breadcrumb', ['trail' => [
    [$city->title, $urls->for($city)],
    ["What's Happening", $urls->channel($city, 'whats-happening', $start ? ['month' => $start->format('Y-m')] : [])],
    [$event->title, null],
]])

<section class="profile-hero-bar">
    <div class="profile-logo-big event-date-big" aria-hidden="true">
        @if (! empty($m['imageUrl']))<img src="{{ $m['imageUrl'] }}" alt="" />
        @elseif ($start)<span>{{ $start->format('M') }}</span><strong>{{ $start->format('j') }}</strong>@endif
    </div>
    <div class="profile-hero-info">
        <h1>{{ $event->title }} @include('partials.draft', ['item' => $event])</h1>
        @if ($event->summary)<p class="tagline">{{ $event->summary }}</p>@endif
        <p class="profile-meta"><span>🗓 {{ \App\Site\Calendar::when($event) }}</span></p>
    </div>
    <div class="profile-hero-actions">
        @if (! empty($m['website']))<a class="btn btn-primary" href="{{ $m['website'] }}" rel="nofollow noopener" target="_blank">Details and tickets</a>@endif
        @if ($canEdit)<a class="btn btn-outline" href="/account/items/{{ $event->id }}/edit">Edit</a>@endif
    </div>
</section>

<div class="area-main">
    <section class="content-block">
        @if (! empty($m['venue']) || ! empty($m['address']))<p class="detail-line">📍 {{ collect([$m['venue'] ?? null, $m['address'] ?? null])->filter()->implode(', ') }}</p>@endif
        @if (! empty($m['price']))<p class="detail-line">🎟 {{ $m['price'] }}</p>@endif
        @if ($host)<p class="detail-line">🤝 Hosted by <a href="{{ $urls->for($host) }}">{{ $host->title }}</a></p>@endif
        @if ($event->content)
            <div class="info-divider"></div>
            @include('partials.markdown', ['text' => $event->content])
        @endif
    </section>
</div>
@endsection
