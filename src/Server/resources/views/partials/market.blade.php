{{--
    The Market for an area: a search box, categories with counts, and the listings.
    $market (Market::browse), $query, $category, $path (this page), $areaName, $cityId (for new listings).
--}}
@php
    $categories = \App\Site\Categories::all();
    $chosen = $category ? ($categories[$category] ?? null) : null;
    $filtered = $query !== '' || $chosen !== null;
    $link = fn (array $q) => $path.(($q = array_filter($q, fn ($v) => $v !== null && $v !== '')) ? '?'.http_build_query($q) : '');
    $listHref = '/account/new/business'.(! empty($cityId) ? '?parent='.$cityId : '');
@endphp
<div id="market" class="area-directory">
    <form class="search-bar" action="{{ $path }}" method="get" role="search">
        <label class="visually-hidden" for="marketQ">Search the Market in {{ $areaName }}</label>
        <input id="marketQ" class="form-control" type="search" name="q" value="{{ $query }}" placeholder="What do you need? e.g. sari-sari store, lechon, remittance" />
        @if ($chosen)<input type="hidden" name="category" value="{{ $category }}" />@endif
        <button class="btn btn-primary" type="submit">Search</button>
    </form>

    @if ($filtered)
        <div class="filters">
            @if ($query !== '')
                <span class="filter">“{{ $query }}” <a href="{{ $link(['category' => $category]) }}" aria-label="Remove the search word">×</a></span>
            @endif
            @if ($chosen)
                <span class="filter"><span aria-hidden="true">{{ $chosen['icon'] }}</span> {{ $chosen['name'] }} <a href="{{ $link(['q' => $query]) }}" aria-label="Remove the category">×</a></span>
            @endif
            <a href="{{ $path }}">Clear search</a>
        </div>
    @endif

    @if (count($market['categoryCounts']) > 0)
        <section class="area-section" aria-labelledby="catHeading">
            <div class="area-section-head"><h2 id="catHeading">Browse by category</h2></div>
            <div class="{{ count($market['categoryCounts']) > 6 ? 'cat-grid' : 'cat-row' }}">
                @foreach ($market['categoryCounts'] as $slug => $count)
                    @continue(! isset($categories[$slug]))
                    <a href="{{ $link(['category' => $slug, 'q' => $query]) }}" class="cat-tile" @if ($slug === $category) aria-current="true" @endif>
                        <div class="cat-icon" aria-hidden="true">{{ $categories[$slug]['icon'] }}</div>
                        <div class="cat-name">{{ $categories[$slug]['name'] }}</div>
                        <div class="cat-count">{{ $count }} {{ Str::plural('listing', $count) }}</div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="area-section" aria-labelledby="bizHeading">
        <div class="area-section-head">
            <h2 id="bizHeading">
                @if ($filtered)
                    {{ $market['businesses']->count() }} {{ Str::plural('listing', $market['businesses']->count()) }} found in {{ $areaName }}
                @else
                    Market listings in {{ $areaName }}
                @endif
            </h2>
        </div>
        @if ($market['businesses']->isEmpty())
            @if ($filtered)
                <p class="text-muted">Nothing matches that search. Try another word or all categories.</p>
            @else
                <div class="invite-card invite-card-wide">
                    <h3>No businesses are listed in {{ $areaName }} yet</h3>
                    <p>Be the first. Listing is free: kababayan find you by name, category and city, and contact you through your profile.</p>
                    <a href="{{ $listHref }}" class="btn btn-primary btn-sm">List your business</a>
                </div>
            @endif
        @else
            <div class="biz-grid">
                @foreach ($market['businesses'] as $business)
                    @include('partials.business-card', ['business' => $business])
                @endforeach
                @if (! $filtered && $market['total'] < 6)
                    <div class="invite-card">
                        <h3>Have a business in {{ $areaName }}?</h3>
                        <p>Listing is free. Kababayan find you by name, category and city.</p>
                        <a href="{{ $listHref }}" class="btn btn-outline btn-sm">List your business</a>
                    </div>
                @endif
            </div>
        @endif
    </section>
</div>
