{{-- A state or city page: its banner and channel bar, then the overview or a channel (section "channel"). --}}
@extends('layouts.site', ['title' => $channel === '' ? $place->title : \App\Site\PlaceChannel::LABELS[$channel].' · '.$place->title, 'description' => $place->summary, 'pageItem' => $channel === '' ? $place : null, 'pictureOf' => $place])
@inject('urls', 'App\Site\Urls')

@section('content')
<section class="area-banner place-banner" aria-labelledby="areaName">
    <p class="eyebrow">
        @if ($isCity)
            @if ($stateUrl)City in <a href="{{ $stateUrl }}">{{ $state->title }}</a>@else{{ $state->title }}@endif
        @else
            State · {{ $place->metadata['code'] ?? '' }}
        @endif
    </p>
    <h1 id="areaName"><a class="place-home" href="{{ $urls->for($place) }}">{{ $place->title }}</a> @include('partials.draft', ['item' => $place])</h1>
    <p class="promise">{{ $place->summary ?: "Find Filipino businesses, communities, events and stories in {$place->title}." }}</p>
    @if ($canEdit)<p><a class="btn btn-outline btn-sm" href="/account/items/{{ $place->id }}/edit">Edit {{ $place->title }}</a></p>@endif
</section>

{{-- Airbnb's category strip: an icon over each label, the current one underlined. --}}
<nav class="place-channels" aria-label="{{ $place->title }} channels">
    <a class="place-channel" href="{{ $urls->for($place) }}" @if ($channel === '') aria-current="page" @endif><span class="place-channel-icon" aria-hidden="true">🏠</span>Overview</a>
    @foreach (\App\Site\PlaceChannel::LABELS as $slug => $label)
        <a class="place-channel" href="{{ $urls->channel($place, $slug) }}" @if ($channel === $slug) aria-current="page" @endif><span class="place-channel-icon" aria-hidden="true">{{ \App\Site\PlaceChannel::ICONS[$slug] }}</span>{{ $label }}</a>
    @endforeach
</nav>

<div class="area-main">
    @yield('channel')
</div>
@endsection
