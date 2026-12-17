@extends('layouts.site', ['title' => 'Home', 'description' => 'Pinoy Central: the Market, places, organisations, articles and blogs of the Filipino community.'])
@inject('urls', 'App\Site\Urls')

@section('content')
<section class="hero">
    <div class="hero-eyebrow">Mabuhay! The Filipino community hub</div>
    <h1>Find <em>Pinoy</em> businesses, groups and stories near you</h1>
    <p>Shop the Market, find your city's Filipino organisations, and read what the community is writing.</p>

    @include('partials.pill-search', [
        'action' => '/market', 'id' => 'q', 'label' => 'What do you need?', 'button' => 'Search the Market',
        'placeholder' => 'e.g. Filipino grocery, lechon, balikbayan box',
        'where' => $cities->mapWithKeys(fn ($city) => [$urls->market($states->firstWhere('id', $city->parent_id), $city) => $city->title])->all(),
    ])
</section>

<div class="area-main">
    @if ($featured->isNotEmpty())
        <section class="channel-row" aria-labelledby="marketHeading">
            <div class="row-head">
                <div><h2 id="marketHeading"><a href="/market">From the Market <span aria-hidden="true">›</span></a></h2><p class="row-sub">Featured and newly listed Filipino businesses.</p></div>
                <a class="row-more" href="/market">Browse the Market</a>
            </div>
            <div class="card-grid">
                @foreach ($featured as $business)
                    @include('partials.business-card', ['business' => $business])
                @endforeach
            </div>
        </section>
    @endif

    @if ($states->isNotEmpty())
        <section class="channel-row" aria-labelledby="placesHeading">
            <div class="row-head">
                <div><h2 id="placesHeading"><a href="/states">Places <span aria-hidden="true">›</span></a></h2><p class="row-sub">Every city has its own events, blogs, Marketplace and communities.</p></div>
                <a class="row-more" href="/states">All places</a>
            </div>
            <ul class="city-links">
                @foreach ($states as $state)
                    @foreach ($cities->where('parent_id', $state->id) as $city)
                        <li><a href="{{ $urls->for($city) }}"><strong>{{ $city->title }}</strong><span>{{ $state->title }}</span></a></li>
                    @endforeach
                @endforeach
            </ul>
        </section>
    @endif

    @if ($posts->isNotEmpty())
        <section class="channel-row" aria-labelledby="postsHeading">
            <div class="row-head">
                <div><h2 id="postsHeading"><a href="/blogs">Latest from the blogs <span aria-hidden="true">›</span></a></h2></div>
                <a class="row-more" href="/blogs">All blogs</a>
            </div>
            <div class="card-grid">
                @foreach ($posts as $post)
                    @include('partials.post-card', ['post' => $post, 'blog' => $blogs->get($post->parent_id)])
                @endforeach
            </div>
        </section>
    @endif

    @if ($organisations->isNotEmpty())
        <section class="channel-row" aria-labelledby="orgsHeading">
            <div class="row-head">
                <div><h2 id="orgsHeading"><a href="/organisations">Organisations <span aria-hidden="true">›</span></a></h2></div>
                <a class="row-more" href="/organisations">All organisations</a>
            </div>
            <div class="card-grid">
                @foreach ($organisations as $organisation)
                    @include('partials.organisation-card', ['organisation' => $organisation])
                @endforeach
            </div>
        </section>
    @endif

    <section class="channel-row invite-band" aria-labelledby="aboutHeading">
        <h2 id="aboutHeading">What is Pinoy Central?</h2>
        <p>Pinoy Central is a shared home for the Filipino community. Filipino businesses list themselves in the Market,
            community organisations have a page of their own, and every state and city has its own articles and blogs.</p>
        <p>Members can write articles and keep a blog too. Joining is free.</p>
        @guest<a class="btn btn-primary" href="/register">Join Pinoy Central</a>@endguest
    </section>
</div>
@endsection
