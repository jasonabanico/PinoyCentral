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
    @include('partials.pill-search', [
        'action' => $path, 'id' => 'marketQ', 'label' => "Search the Marketplace in {$areaName}", 'value' => $query,
        'placeholder' => 'What do you need? e.g. sari-sari store, lechon, remittance', 'hidden' => ['category' => $chosen ? $category : null],
    ])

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
        {{-- Airbnb's category strip: an icon over each label, the chosen one underlined. --}}
        <nav class="cat-strip" aria-label="Categories">
            <a href="{{ $link(['q' => $query]) }}" class="cat-strip-item" @if (! $chosen) aria-current="true" @endif>
                <span class="cat-strip-icon" aria-hidden="true">✨</span><span>All</span><span class="cat-count">{{ $market['total'] }}</span>
            </a>
            @foreach ($market['categoryCounts'] as $slug => $count)
                @continue(! isset($categories[$slug]))
                <a href="{{ $link(['category' => $slug, 'q' => $query]) }}" class="cat-strip-item" @if ($slug === $category) aria-current="true" @endif>
                    <span class="cat-strip-icon" aria-hidden="true">{{ $categories[$slug]['icon'] }}</span>
                    <span>{{ $categories[$slug]['name'] }}</span>
                    <span class="cat-count">{{ $count }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <section class="area-section" aria-labelledby="bizHeading">
        <div class="row-head">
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
            <div class="card-grid">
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
