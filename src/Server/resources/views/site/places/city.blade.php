@extends('layouts.site', ['title' => $city->title, 'description' => $city->summary])
@inject('urls', 'App\Site\Urls')

@section('content')
<section class="area-banner" aria-labelledby="areaName">
    <p class="eyebrow">City in <a href="{{ $urls->for($state) }}">{{ $state->title }}</a></p>
    <h1 id="areaName">{{ $city->title }} @include('partials.draft', ['item' => $city])</h1>
    <p class="promise">{{ $city->summary ?: "Find Filipino businesses, organisations and stories in {$city->title}." }}</p>
    @if ($canEdit)<p><a class="btn btn-outline btn-sm" href="/account/items/{{ $city->id }}/edit">Edit {{ $city->title }}</a></p>@endif
</section>

<div class="area-main">
    @include('partials.about', ['text' => $city->content, 'name' => $city->title])
    @include('partials.tabs', ['sections' => $sections, 'alwaysShow' => true])

    @if ($sections['tab'] === 'main')
        @include('partials.market', [
            'market' => $market, 'query' => $query, 'category' => $category,
            'path' => $urls->for($city), 'areaName' => $city->title, 'cityId' => $city->id,
        ])
        @if ($organisations->isNotEmpty())
            @include('site.organisations.list', ['organisations' => $organisations, 'heading' => "Organisations in {$city->title}"])
        @endif
    @else
        @include('partials.sections', ['sections' => $sections])
    @endif
</div>
@endsection
