{{-- A Market listing in a list: a photo-first card. --}}
@inject('urls', 'App\Site\Urls')
@inject('catalog', 'App\Site\Catalog')
@php
    $primary = \App\Site\Categories::forSlugs(\App\Site\Market::categoriesOf($business))[0] ?? null;
    $city = $catalog->find($business->parent_id);
@endphp
@include('partials.card', [
    'href' => $urls->for($business),
    'title' => $business->title,
    'image' => $business->metadata['imageUrl'] ?? $business->metadata['logoUrl'] ?? null,
    'icon' => $primary['icon'] ?? '🏪',
    'badge' => \App\Site\Market::isFeatured($business) ? 'Featured' : null,
    'lines' => [collect([$primary['name'] ?? null, $city?->title])->filter()->implode(' · ')],
    'summary' => $business->summary,
    'draftItem' => $business,
])
