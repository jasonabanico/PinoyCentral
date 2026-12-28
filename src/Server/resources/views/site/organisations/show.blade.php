@extends('layouts.site', ['title' => $organisation->title, 'description' => $organisation->summary, 'pageItem' => $organisation])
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
        @if (! empty($m['website']))<a class="btn btn-outline" href="/out/{{ $organisation->id }}" rel="nofollow noopener" target="_blank">Website</a>@endif
        @if ($canEdit)<a class="btn btn-outline" href="/account/items/{{ $organisation->id }}/edit">Edit</a>@endif
    </div>
</section>

<div class="area-main">
    @include('partials.tabs', ['sections' => $sections])
    @if ($sections['tab'] === 'main')
        <div class="detail-layout">
            <div class="detail-main">
                @include('partials.cover', ['item' => $organisation])
                <section class="detail-section">
                    <h2>About</h2>
                    @include('partials.markdown', ['text' => $organisation->content ?: $organisation->summary])
                    @if ($organisation->tags)
                        <ul class="pill-list" aria-label="Tags">@foreach ($organisation->tags as $tag)<li class="pill">{{ $tag }}</li>@endforeach</ul>
                    @endif
                </section>
                @include('partials.gallery', ['item' => $organisation])
                @include('partials.social', ['item' => $organisation])
                @include('partials.share', ['item' => $organisation])
            </div>
            @if (! empty($m['contactEmail']) || ! empty($m['contactPhone']) || ! empty($m['address']) || ! empty($m['website']))
                <aside class="detail-rail">
                    <div class="rail-card">
                        <h2>Get in touch</h2>
                        <ul class="amenity-list">
                            @if (! empty($m['address']))<li><span class="amenity-icon" aria-hidden="true">📍</span>{{ $m['address'] }}</li>@endif
                            @if (! empty($m['contactPhone']))<li><span class="amenity-icon" aria-hidden="true">📞</span>{{ $m['contactPhone'] }}</li>@endif
                            @if (! empty($m['contactEmail']))<li><span class="amenity-icon" aria-hidden="true">✉️</span><a href="mailto:{{ $m['contactEmail'] }}">{{ $m['contactEmail'] }}</a></li>@endif
                        </ul>
                        @if (! empty($m['website']))<a class="btn btn-primary w-full" href="/out/{{ $organisation->id }}" rel="nofollow noopener" target="_blank">Visit their website</a>@endif
                    </div>
                </aside>
            @endif
        </div>
        @include('partials.events', ['events' => $events, 'addUrl' => $canEdit ? '/account/new/event?'.http_build_query(['parent' => $city?->id, 'host' => $organisation->id]) : null])
        @if ($members->isNotEmpty())
            <section class="area-section" aria-labelledby="membersHeading">
                <div class="row-head"><h2 id="membersHeading">Member businesses</h2></div>
                <div class="card-grid">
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
