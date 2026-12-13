{{-- A state's or city's own page: every channel featured equally, each with a taste of what is in it. --}}
@extends('site.places._layout')
@inject('urls', 'App\Site\Urls')
@use('App\Site\PlaceChannel')

@section('channel')
@include('partials.about', ['text' => $place->content, 'name' => $place->title])

@if (! $isCity)
    <section class="area-section" aria-labelledby="citiesHeading">
        <div class="area-section-head"><h2 id="citiesHeading">Cities in {{ $place->title }}</h2></div>
        @if ($cities->isEmpty())
            <p class="text-muted">No cities are listed in {{ $place->title }} yet.</p>
        @else
            <ul class="chips">
                @foreach ($cities as $c)<li><a href="{{ $urls->for($c) }}">{{ $c->title }}</a></li>@endforeach
            </ul>
        @endif
    </section>
@endif

@php
    $panel = fn (string $slug) => ['slug' => $slug, 'label' => PlaceChannel::LABELS[$slug], 'icon' => PlaceChannel::ICONS[$slug], 'url' => $urls->channel($place, $slug)];
@endphp
<div class="channel-panels">
    @php($p = $panel(PlaceChannel::MARKETPLACE))
    <section class="channel-panel" aria-labelledby="panel-{{ $p['slug'] }}">
        <header><span class="channel-icon" aria-hidden="true">{{ $p['icon'] }}</span><h2 id="panel-{{ $p['slug'] }}"><a href="{{ $p['url'] }}">{{ $p['label'] }}</a></h2></header>
        <p class="channel-blurb">Filipino businesses in {{ $place->title }}.</p>
        <ul class="channel-items">
            @forelse ($market['businesses']->take(3) as $business)
                <li><a href="{{ $urls->for($business) }}">{{ $business->title }}</a>@if ($business->summary)<span>{{ $business->summary }}</span>@endif</li>
            @empty
                <li class="text-muted">No listings yet.</li>
            @endforelse
        </ul>
        <a class="channel-more" href="{{ $p['url'] }}">{{ $market['total'] > 0 ? "Browse all {$market['total']} ".Str::plural('listing', $market['total']) : 'Open the Marketplace' }} →</a>
    </section>

    @php($p = $panel(PlaceChannel::BLOGS))
    <section class="channel-panel" aria-labelledby="panel-{{ $p['slug'] }}">
        <header><span class="channel-icon" aria-hidden="true">{{ $p['icon'] }}</span><h2 id="panel-{{ $p['slug'] }}"><a href="{{ $p['url'] }}">{{ $p['label'] }}</a></h2></header>
        <p class="channel-blurb">Stories and news from {{ $place->title }}.</p>
        <ul class="channel-items">
            @forelse ($posts as $post)
                <li><a href="{{ $urls->for($post) }}">{{ $post->title }}</a><span>{{ $blogsById->get($post->parent_id)?->title }} · {{ $post->published_at?->format('j M Y') }}</span></li>
            @empty
                <li class="text-muted">No posts yet.</li>
            @endforelse
        </ul>
        <a class="channel-more" href="{{ $p['url'] }}">Read the blogs →</a>
    </section>

    @php($p = $panel(PlaceChannel::COMMUNITIES))
    <section class="channel-panel" aria-labelledby="panel-{{ $p['slug'] }}">
        <header><span class="channel-icon" aria-hidden="true">{{ $p['icon'] }}</span><h2 id="panel-{{ $p['slug'] }}"><a href="{{ $p['url'] }}">{{ $p['label'] }}</a></h2></header>
        <p class="channel-blurb">Organisations, clubs and associations.</p>
        <ul class="channel-items">
            @forelse ($organisations->take(3) as $organisation)
                <li><a href="{{ $urls->for($organisation) }}">{{ $organisation->title }}</a>@if ($organisation->summary)<span>{{ $organisation->summary }}</span>@endif</li>
            @empty
                <li class="text-muted">No organisations yet.</li>
            @endforelse
        </ul>
        <a class="channel-more" href="{{ $p['url'] }}">{{ $organisations->count() > 0 ? "See all {$organisations->count()} ".Str::plural('community', $organisations->count()) : 'Open Communities' }} →</a>
    </section>

    @php($p = $panel(PlaceChannel::EVENTS))
    <section class="channel-panel" aria-labelledby="panel-{{ $p['slug'] }}">
        <header><span class="channel-icon" aria-hidden="true">{{ $p['icon'] }}</span><h2 id="panel-{{ $p['slug'] }}"><a href="{{ $p['url'] }}">{{ $p['label'] }}</a></h2></header>
        <p class="channel-blurb">Events coming up.</p>
        <ul class="channel-items">
            @forelse ($upcoming as $event)
                @php($start = \App\Site\Calendar::startOf($event))
                <li><a href="{{ $urls->for($event) }}">{{ $event->title }}</a><span>{{ $start?->format('D j M, g:i a') }}@if (! empty($event->metadata['venue'])) · {{ $event->metadata['venue'] }}@endif</span></li>
            @empty
                <li class="text-muted">Nothing coming up yet.</li>
            @endforelse
        </ul>
        <a class="channel-more" href="{{ $p['url'] }}">See the calendar →</a>
    </section>

    @php($p = $panel(PlaceChannel::PARTNERS))
    <section class="channel-panel" aria-labelledby="panel-{{ $p['slug'] }}">
        <header><span class="channel-icon" aria-hidden="true">{{ $p['icon'] }}</span><h2 id="panel-{{ $p['slug'] }}"><a href="{{ $p['url'] }}">{{ $p['label'] }}</a></h2></header>
        <p class="channel-blurb">The people who support the community.</p>
        <ul class="channel-items">
            @forelse ($partners->take(3) as $partner)
                <li><a href="{{ $urls->for($partner) }}">{{ $partner->title }}</a>@if ($partner->summary)<span>{{ $partner->summary }}</span>@endif</li>
            @empty
                <li class="text-muted">No partners yet.</li>
            @endforelse
        </ul>
        <a class="channel-more" href="{{ $p['url'] }}">Meet our partners →</a>
    </section>
</div>
@endsection
