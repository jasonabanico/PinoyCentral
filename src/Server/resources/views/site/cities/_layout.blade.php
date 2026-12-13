{{-- A city page: its banner and channel bar, then the channel (section "channel"). --}}
@extends('layouts.site', ['title' => $channel === '' ? $city->title : \App\Site\CityChannel::LABELS[$channel].' · '.$city->title, 'description' => $city->summary])
@inject('urls', 'App\Site\Urls')

@section('content')
<section class="area-banner city-banner" aria-labelledby="areaName">
    <p class="eyebrow">@if ($stateUrl)City in <a href="{{ $stateUrl }}">{{ $state->title }}</a>@else{{ $state->title }}@endif</p>
    <h1 id="areaName">{{ $city->title }} @include('partials.draft', ['item' => $city])</h1>
    <p class="promise">{{ $city->summary ?: "Find Filipino businesses, communities, events and stories in {$city->title}." }}</p>
    @if ($canEdit)<p><a class="btn btn-outline btn-sm" href="/account/items/{{ $city->id }}/edit">Edit {{ $city->title }}</a></p>@endif
</section>

<nav class="city-channels" aria-label="{{ $city->title }} channels">
    @foreach (\App\Site\CityChannel::LABELS as $slug => $label)
        <a class="city-channel" href="{{ $urls->channel($city, $slug) }}" @if ($channel === $slug) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

<div class="area-main">
    @yield('channel')
</div>
@endsection
