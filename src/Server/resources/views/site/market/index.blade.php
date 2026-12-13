@php($areaName = $city?->title ?? $state?->title ?? 'Pinoy Central')
@extends('layouts.site', ['title' => $city ? "Market in {$city->title}" : ($state ? "Market in {$state->title}" : 'Market')])
@inject('urls', 'App\Site\Urls')

@section('content')
<section class="area-banner" aria-labelledby="marketName">
    <p class="eyebrow">
        <a href="/market">Market</a>
        @if ($state) · <a href="{{ $urls->market($state) }}">{{ $state->title }}</a>@endif
        @if ($city) · {{ $city->title }}@endif
    </p>
    <h1 id="marketName">Market{{ $state ? " in {$areaName}" : '' }}</h1>
    <p class="promise">Filipino businesses, written up by the people who run them. Search by what you need, then contact them directly.</p>
</section>

<div class="area-main">
    @if ($city === null && $cities->isNotEmpty())
        <div class="suburb-row" role="group" aria-label="Cities">
            <span class="suburb-label">{{ $state ? 'Cities' : 'Places' }}</span>
            <ul class="chips">
                @foreach ($cities as $c)
                    @php($count = $market['cityCounts'][$c->id] ?? 0)
                    <li><a href="{{ $urls->market($state ?? $states->firstWhere('id', $c->parent_id), $c) }}">{{ $c->title }} <span class="text-muted">({{ $count }})</span></a></li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('partials.market', [
        'market' => $market, 'query' => $query, 'category' => $category,
        'path' => $urls->market($state, $city), 'areaName' => $areaName, 'cityId' => $city?->id,
    ])
</div>
@endsection
