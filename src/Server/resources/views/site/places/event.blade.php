{{-- An event's own small site. Before it: what, when, program, who, tickets. After it, at the same address: the report and photos first. --}}
@use('App\Site\Calendar')
@use('App\Site\Events')
@extends('layouts.site', ['title' => $event->title, 'description' => $event->summary, 'pageItem' => $event])
@inject('urls', 'App\Site\Urls')
@php($m = $event->metadata)
@php($start = Calendar::startOf($event))
@php($program = Events::program($event))
@php($tickets = ! $isOver && ! empty($m['website']))
@php($report = $isOver ? ($m['report'] ?? null) : null)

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
        @if (Events::isCoBranded($event))<p class="hero-mark"><img src="/img/logo-pin.png" alt="" width="20" height="20" /> A Pinoy Central event</p>@endif
        <h1>{{ $event->title }} @include('partials.draft', ['item' => $event])</h1>
        @if ($event->summary)<p class="tagline">{{ $event->summary }}</p>@endif
        <p class="profile-meta"><span>🗓 {{ Calendar::when($event) }}</span>@if ($isOver)<span>This event has finished</span>@endif</p>
    </div>
    <div class="profile-hero-actions">
        @if ($tickets)<a class="btn btn-primary" href="/out/{{ $event->id }}" rel="nofollow noopener" target="_blank">Details and tickets</a>@endif
        @if ($canEdit)<a class="btn btn-outline" href="/account/items/{{ $event->id }}/edit">{{ $isOver && ! $report ? 'Add a report and photos' : 'Edit' }}</a>@endif
    </div>
</section>

<div class="area-main">
    <div class="detail-layout">
        <div class="detail-main">
            @include('partials.cover', ['item' => $event])
            @if ($report)
                <section class="detail-section" aria-labelledby="reportHeading">
                    <h2 id="reportHeading">How it went</h2>
                    @include('partials.markdown', ['text' => $report])
                </section>
            @endif
            @if ($isOver)@include('partials.gallery', ['item' => $event])@endif
            <section class="detail-section">
                <h2>About this event</h2>
                @include('partials.markdown', ['text' => $event->content ?: $event->summary])
            </section>
            @if ($program)
                <section class="detail-section" aria-labelledby="programHeading">
                    <h2 id="programHeading">Program</h2>
                    <ol class="program">
                        @foreach ($program as $row)<li>@if ($row['time'] !== '')<span class="program-time">{{ $row['time'] }}</span>@endif<span class="program-what">{{ $row['what'] }}</span></li>@endforeach
                    </ol>
                </section>
            @endif
            @unless ($isOver)@include('partials.gallery', ['item' => $event])@endunless
            @if ($articles->isNotEmpty() || $canWrite)
                <section class="detail-section" aria-labelledby="storiesHeading">
                    <h2 id="storiesHeading">Stories from this event</h2>
                    <ul class="link-list">@foreach ($articles as $article)<li><a href="{{ $urls->for($article) }}"><strong>{{ $article->title }}</strong></a> @include('partials.draft', ['item' => $article])@if ($article->summary)<span>{{ $article->summary }}</span>@endif</li>@endforeach</ul>
                    @if ($canWrite)<p class="mt-4"><a class="btn btn-outline btn-sm" href="/account/new/article?parent={{ $event->id }}">Write a story</a></p>@endif
                </section>
            @endif
            @if ($host)
                <section class="detail-section" aria-labelledby="hostHeading">
                    <h2 id="hostHeading">Hosted by</h2>
                    <ul class="link-list"><li><a href="{{ $urls->for($host) }}"><strong>{{ $host->title }}</strong></a>@if ($host->summary)<span>{{ $host->summary }}</span>@endif</li></ul>
                </section>
            @endif
            @if ($suppliers->isNotEmpty())
                <section class="detail-section" aria-labelledby="suppliersHeading">
                    <h2 id="suppliersHeading">Event suppliers</h2>
                    <ul class="link-list">@foreach ($suppliers as $supplier)<li><a href="{{ $urls->for($supplier) }}"><strong>{{ $supplier->title }}</strong></a>@if ($supplier->summary)<span>{{ $supplier->summary }}</span>@endif</li>@endforeach</ul>
                </section>
            @endif
            @if ($ambassadors->isNotEmpty())
                <section class="detail-section" aria-labelledby="ambassadorsHeading">
                    <h2 id="ambassadorsHeading">Covered by</h2>
                    <ul class="link-list">@foreach ($ambassadors as $profile)<li><a href="{{ $urls->for($profile) }}"><strong>{{ \App\Site\Members::name($profile) }}</strong></a><span>Community ambassador</span></li>@endforeach</ul>
                </section>
            @endif
            @include('partials.share', ['item' => $event])
        </div>
        <aside class="detail-rail">
            <div class="rail-card">
                @if ($start)<p class="rail-date"><strong>{{ $start->format('l j F') }}</strong></p>@endif
                <ul class="amenity-list">
                    <li><span class="amenity-icon" aria-hidden="true">🗓</span>{{ Calendar::when($event) }}</li>
                    @if (! empty($m['venue']) || ! empty($m['address']))<li><span class="amenity-icon" aria-hidden="true">📍</span>{{ collect([$m['venue'] ?? null, $m['address'] ?? null])->filter()->implode(', ') }}</li>@endif
                    @if (! empty($m['price']) && ! $isOver)<li><span class="amenity-icon" aria-hidden="true">🎟</span>{{ $m['price'] }}</li>@endif
                    @if ($host)<li><span class="amenity-icon" aria-hidden="true">🤝</span><span>Hosted by <a href="{{ $urls->for($host) }}">{{ $host->title }}</a></span></li>@endif
                </ul>
                @if ($tickets)<a class="btn btn-primary w-full" href="/out/{{ $event->id }}" rel="nofollow noopener" target="_blank">Details and tickets</a>@endif
                @if ($isOver)<p class="text-muted text-sm">This event has finished.</p><a class="btn btn-outline w-full" href="{{ $urls->channel($city, 'whats-happening') }}">See what's coming up</a>@endif
            </div>
        </aside>
    </div>
</div>
@endsection
