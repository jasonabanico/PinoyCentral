@extends('layouts.site', ['title' => $event->title, 'description' => $event->summary, 'pageItem' => $event])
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
        @if ($start)<span>{{ $start->format('M') }}</span><strong>{{ $start->format('j') }}</strong>@endif
    </div>
    <div class="profile-hero-info">
        <h1>{{ $event->title }} @include('partials.draft', ['item' => $event])</h1>
        @if ($event->summary)<p class="tagline">{{ $event->summary }}</p>@endif
        <p class="profile-meta"><span>🗓 {{ \App\Site\Calendar::when($event) }}</span></p>
    </div>
    <div class="profile-hero-actions">
        @if (! empty($m['website']))<a class="btn btn-primary" href="/out/{{ $event->id }}" rel="nofollow noopener" target="_blank">Details and tickets</a>@endif
        @if ($canEdit)<a class="btn btn-outline" href="/account/items/{{ $event->id }}/edit">Edit</a>@endif
    </div>
</section>

<div class="area-main">
    <div class="detail-layout">
        <div class="detail-main">
            @include('partials.cover', ['item' => $event])
            <section class="detail-section">
                <h2>About this event</h2>
                @include('partials.markdown', ['text' => $event->content ?: $event->summary])
            </section>
            @include('partials.gallery', ['item' => $event])
            @if ($host)
                <section class="detail-section" aria-labelledby="hostHeading">
                    <h2 id="hostHeading">Hosted by</h2>
                    <ul class="link-list"><li><a href="{{ $urls->for($host) }}"><strong>{{ $host->title }}</strong></a>@if ($host->summary)<span>{{ $host->summary }}</span>@endif</li></ul>
                </section>
            @endif
            @include('partials.share', ['item' => $event])
        </div>
        <aside class="detail-rail">
            <div class="rail-card">
                @if ($start)<p class="rail-date"><strong>{{ $start->format('l j F') }}</strong></p>@endif
                <ul class="amenity-list">
                    <li><span class="amenity-icon" aria-hidden="true">🗓</span>{{ \App\Site\Calendar::when($event) }}</li>
                    @if (! empty($m['venue']) || ! empty($m['address']))<li><span class="amenity-icon" aria-hidden="true">📍</span>{{ collect([$m['venue'] ?? null, $m['address'] ?? null])->filter()->implode(', ') }}</li>@endif
                    @if (! empty($m['price']))<li><span class="amenity-icon" aria-hidden="true">🎟</span>{{ $m['price'] }}</li>@endif
                    @if ($host)<li><span class="amenity-icon" aria-hidden="true">🤝</span><span>Hosted by <a href="{{ $urls->for($host) }}">{{ $host->title }}</a></span></li>@endif
                </ul>
                @if (! empty($m['website']))<a class="btn btn-primary w-full" href="/out/{{ $event->id }}" rel="nofollow noopener" target="_blank">Details and tickets</a>@endif
            </div>
        </aside>
    </div>
</div>
@endsection
