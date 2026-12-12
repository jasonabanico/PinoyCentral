@extends('layouts.site', ['title' => $state->title, 'description' => $state->summary])
@inject('urls', 'App\Site\Urls')

@section('content')
<section class="area-banner" aria-labelledby="areaName">
    <p class="eyebrow">State · {{ $state->metadata['code'] ?? '' }} · <a href="/states">All places</a></p>
    <h1 id="areaName">{{ $state->title }} @include('partials.draft', ['item' => $state])</h1>
    <p class="promise">{{ $state->summary ?: "The Filipino community in {$state->title}: its Market, organisations, articles and blogs." }}</p>
    @if ($canEdit)<p><a class="btn btn-outline btn-sm" href="/account/items/{{ $state->id }}/edit">Edit {{ $state->title }}</a></p>@endif
</section>

<div class="area-main">
    @include('partials.about', ['text' => $state->content, 'name' => $state->title])
    @include('partials.tabs', ['sections' => $sections, 'alwaysShow' => true])

    @if ($sections['tab'] === 'main')
        <section class="area-section" aria-labelledby="citiesHeading">
            <div class="area-section-head"><h2 id="citiesHeading">Cities in {{ $state->title }}</h2></div>
            @if ($cities->isEmpty())
                <p class="text-muted">No cities are listed in {{ $state->title }} yet.</p>
            @else
                <div class="hub-grid">
                    @foreach ($cities as $city)
                        @php($count = $market['cityCounts'][$city->id] ?? 0)
                        <a href="{{ $urls->for($city) }}" class="hub-card">
                            <p class="count">{{ $count }} Market {{ Str::plural('listing', $count) }}</p>
                            <h3>{{ $city->title }}</h3>
                            @if ($city->summary)<p class="text-muted text-sm">{{ $city->summary }}</p>@endif
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($market['businesses']->isNotEmpty())
            <section class="area-section" aria-labelledby="marketHeading">
                <div class="area-section-head">
                    <h2 id="marketHeading">From the Market in {{ $state->title }}</h2>
                    <a href="{{ $urls->market($state) }}">All {{ $market['total'] }} {{ Str::plural('listing', $market['total']) }}</a>
                </div>
                <div class="biz-grid">
                    @foreach ($market['businesses']->take(6) as $business)
                        @include('partials.business-card', ['business' => $business])
                    @endforeach
                </div>
            </section>
        @endif

        @if ($organisations->isNotEmpty())
            @include('site.organisations.list', ['organisations' => $organisations, 'heading' => "Organisations in {$state->title}"])
        @endif
    @else
        @include('partials.sections', ['sections' => $sections])
    @endif
</div>
@endsection
