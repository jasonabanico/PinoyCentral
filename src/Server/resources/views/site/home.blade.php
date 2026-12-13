@extends('layouts.site', ['title' => 'Home', 'description' => 'Pinoy Central: the Market, places, organisations, articles and blogs of the Filipino community.'])
@inject('urls', 'App\Site\Urls')

@section('content')
<section class="hero">
    <div class="hero-eyebrow">Mabuhay! The Filipino community hub</div>
    <h1>Find <em>Pinoy</em> businesses, groups and stories near you</h1>
    <p>Shop the Market, find your city's Filipino organisations, and read what the community is writing.</p>

    <form class="hero-search cols-3" action="/market" method="get" role="search">
        <label for="q">What do you need?</label>
        <input class="form-control" id="q" name="q" type="search" placeholder="e.g. Filipino grocery, lechon, balikbayan box" />
        <label for="where">Where</label>
        <select class="form-control" id="where" onchange="this.form.action = this.value || '/market'">
            <option value="">All places</option>
            @foreach ($cities as $city)
                <option value="{{ $urls->market($states->firstWhere('id', $city->parent_id), $city) }}">{{ $city->title }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary" type="submit">Search the Market</button>
    </form>
</section>

@if ($featured->isNotEmpty())
    <section class="section">
        <div class="section-hdr-row">
            <div>
                <h2>From the Market</h2>
                <p class="text-muted">Featured and newly listed Filipino businesses.</p>
            </div>
            <a href="/market" class="btn btn-outline">Browse the Market</a>
        </div>
        <div class="biz-grid">
            @foreach ($featured as $business)
                @include('partials.business-card', ['business' => $business])
            @endforeach
        </div>
    </section>
@endif

@if ($states->isNotEmpty())
    <section class="section" style="background:var(--tint);">
        <div class="section-hdr-row"><h2>Places</h2><a href="/states" class="btn btn-outline">All places</a></div>
        <div class="hub-grid">
            @foreach ($states as $state)
                @foreach ($cities->where('parent_id', $state->id) as $city)
                    <a href="{{ $urls->for($city) }}" class="hub-card">
                        <p class="count">{{ $state->title }}</p>
                        <h3>{{ $city->title }}</h3>
                        @if ($city->summary)<p class="text-muted text-sm">{{ $city->summary }}</p>@endif
                    </a>
                @endforeach
            @endforeach
        </div>
    </section>
@endif

@if ($posts->isNotEmpty() || $organisations->isNotEmpty())
    <section class="section">
        <div class="home-columns">
            @if ($posts->isNotEmpty())
                <div>
                    <div class="section-hdr-row"><h2>Latest from the blogs</h2><a href="/blogs">All blogs</a></div>
                    @foreach ($posts as $post)
                        <article class="page-item">
                            <h3><a href="{{ $urls->for($post) }}">{{ $post->title }}</a></h3>
                            <p class="text-muted text-sm">{{ $blogs->get($post->parent_id)?->title }} · {{ $post->published_at?->format('j M Y') }}</p>
                            @if ($post->summary)<p>{{ $post->summary }}</p>@endif
                        </article>
                    @endforeach
                </div>
            @endif
            @if ($organisations->isNotEmpty())
                <div>
                    <div class="section-hdr-row"><h2>Organisations</h2><a href="/organisations">All organisations</a></div>
                    @foreach ($organisations as $organisation)
                        <article class="page-item">
                            <h3><a href="{{ $urls->for($organisation) }}">{{ $organisation->title }}</a></h3>
                            @if ($organisation->summary)<p class="text-muted">{{ $organisation->summary }}</p>@endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif

<section class="section" style="background:var(--tint);">
    <div class="container" style="max-width:720px;text-align:center;">
        <h2 style="margin-bottom:16px;">What is Pinoy Central?</h2>
        <p style="font-size:17px;margin-bottom:16px;">
            Pinoy Central is a shared home for the Filipino community. Filipino businesses list themselves in the Market,
            community organisations have a page of their own, and every state and city has its own articles and blogs.
        </p>
        <p style="font-size:17px;margin-bottom:24px;">Members can write articles and keep a blog too. Joining is free.</p>
        @guest<a class="btn btn-primary" href="/register">Join Pinoy Central</a>@endguest
    </div>
</section>
@endsection
