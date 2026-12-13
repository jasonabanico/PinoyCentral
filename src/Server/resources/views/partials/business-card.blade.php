{{-- A Market listing in a list. --}}
@inject('urls', 'App\Site\Urls')
@inject('catalog', 'App\Site\Catalog')
@php
    $primary = \App\Site\Categories::forSlugs(\App\Site\Market::categoriesOf($business))[0] ?? null;
    $city = $catalog->find($business->parent_id);
    $href = $urls->for($business);
    $logo = $business->metadata['logoUrl'] ?? null;
@endphp
<div class="biz-card biz-card-v2">
    <div class="biz-card-top">
        <div class="biz-card-icon" aria-hidden="true">@if ($logo)<img src="{{ $logo }}" alt="" />@else{{ $primary['icon'] ?? '🏪' }}@endif</div>
        <h3><a href="{{ $href }}">{{ $business->title }}</a></h3>
    </div>
    @if (\App\Site\Market::isFeatured($business))<span class="pill pill-featured">Featured</span>@endif
    @if ($primary)<span class="biz-category">{{ $primary['name'] }}</span>@endif
    @if ($city)
        <p class="biz-location">
            <svg class="ico ico-sm" aria-hidden="true" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
            {{ $city->title }}
        </p>
    @endif
    @if ($business->summary)<p class="biz-summary">{{ $business->summary }}</p>@endif
    <div class="biz-card-footer">
        <a href="{{ $href }}" class="btn btn-primary btn-sm w-full">View profile</a>
    </div>
</div>
