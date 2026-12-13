@extends('layouts.site', ['title' => $organisation->title, 'description' => $organisation->summary])
@inject('urls', 'App\Site\Urls')
@php($m = $organisation->metadata)

@section('content')
@include('partials.breadcrumb', ['trail' => [['Organisations', '/organisations'], [$organisation->title, null]]])

<section class="profile-hero-bar">
    <div class="profile-logo-big" aria-hidden="true">@if (! empty($m['logoUrl']))<img src="{{ $m['logoUrl'] }}" alt="" />@else🤝@endif</div>
    <div class="profile-hero-info">
        <h1>{{ $organisation->title }} @include('partials.draft', ['item' => $organisation])</h1>
        @if ($organisation->summary)<p class="tagline">{{ $organisation->summary }}</p>@endif
        @if ($city)<p class="profile-meta">📍 <a href="{{ $urls->for($city) }}">{{ $city->title }}</a></p>@endif
    </div>
    <div class="profile-hero-actions">
        @if (! empty($m['website']))<a class="btn btn-outline" href="{{ $m['website'] }}" rel="nofollow noopener" target="_blank">Website</a>@endif
        @if ($canEdit)<a class="btn btn-outline" href="/account/items/{{ $organisation->id }}/edit">Edit</a>@endif
    </div>
</section>

<div class="area-main">
    @include('partials.tabs', ['sections' => $sections])
    @if ($sections['tab'] === 'main')
        <section class="content-block">
            <h2>About</h2>
            @include('partials.markdown', ['text' => $organisation->content ?: $organisation->summary])
            @if (! empty($m['contactEmail']) || ! empty($m['contactPhone']) || ! empty($m['address']))
                <div class="info-divider"></div>
                @if (! empty($m['address']))<p class="detail-line">📍 {{ $m['address'] }}</p>@endif
                @if (! empty($m['contactPhone']))<p class="detail-line">📞 {{ $m['contactPhone'] }}</p>@endif
                @if (! empty($m['contactEmail']))<p class="detail-line">✉️ <a href="mailto:{{ $m['contactEmail'] }}">{{ $m['contactEmail'] }}</a></p>@endif
            @endif
        </section>
        @if ($members->isNotEmpty())
            <section class="area-section" aria-labelledby="membersHeading">
                <div class="area-section-head"><h2 id="membersHeading">Member businesses</h2></div>
                <div class="biz-grid">
                    @foreach ($members as $business)
                        @include('partials.business-card', ['business' => $business])
                    @endforeach
                </div>
            </section>
        @endif
    @else
        @include('partials.sections', ['sections' => $sections])
    @endif
</div>
@endsection
