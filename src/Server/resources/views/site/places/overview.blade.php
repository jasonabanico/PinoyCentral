{{-- A state's or city's own page: every channel featured equally, each as one row of cards (Airbnb's
     "Popular homes in …" rows), in the order of PlaceChannel::LABELS. --}}
@extends('site.places._layout')
@inject('urls', 'App\Site\Urls')
@use('App\Site\PlaceChannel')

@section('channel')
@include('partials.about', ['text' => $place->content, 'name' => $place->title])

@if (! $isCity)
    <section class="area-section" aria-labelledby="citiesHeading">
        <div class="row-head"><h2 id="citiesHeading">Cities in {{ $place->title }}</h2></div>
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
    $rows = [
        PlaceChannel::EVENTS => ['items' => $upcoming, 'sub' => 'Events coming up.', 'more' => 'See the calendar', 'empty' => 'Nothing coming up yet.'],
        PlaceChannel::BLOGS => ['items' => $posts, 'sub' => "Stories and news from {$place->title}.", 'more' => 'Read the blogs', 'empty' => 'No posts yet.'],
        PlaceChannel::MARKETPLACE => ['items' => $market['businesses']->take(4), 'sub' => "Filipino businesses in {$place->title}.",
            'more' => $market['total'] > 0 ? "Browse all {$market['total']} ".Str::plural('listing', $market['total']) : 'Open the Marketplace', 'empty' => 'No listings yet.'],
        PlaceChannel::COMMUNITIES => ['items' => $organisations->take(4), 'sub' => 'Organisations, clubs and associations.',
            'more' => $organisations->count() > 0 ? "See all {$organisations->count()} ".Str::plural('community', $organisations->count()) : 'Open Communities', 'empty' => 'No organisations yet.'],
    ];
@endphp
@foreach (PlaceChannel::LABELS as $slug => $label)
    @php($row = $rows[$slug])
    <section class="channel-row" aria-labelledby="row-{{ $slug }}">
        <div class="row-head">
            <div>
                <h2 id="row-{{ $slug }}"><a href="{{ $urls->channel($place, $slug) }}">{{ $label }} <span aria-hidden="true">›</span></a></h2>
                <p class="row-sub">{{ $row['sub'] }}</p>
            </div>
            <a class="row-more" href="{{ $urls->channel($place, $slug) }}">{{ $row['more'] }}</a>
        </div>
        @if ($row['items']->isEmpty())
            <p class="row-empty">{{ $row['empty'] }}</p>
        @else
            <div class="card-grid">
                @foreach ($row['items'] as $item)
                    @switch($slug)
                        @case(PlaceChannel::EVENTS) @include('site.places.event-card', ['event' => $item]) @break
                        @case(PlaceChannel::BLOGS) @include('partials.post-card', ['post' => $item, 'blog' => $blogsById->get($item->parent_id)]) @break
                        @case(PlaceChannel::MARKETPLACE) @include('partials.business-card', ['business' => $item]) @break
                        @default @include('partials.organisation-card', ['organisation' => $item])
                    @endswitch
                @endforeach
            </div>
        @endif
    </section>
@endforeach
@endsection
