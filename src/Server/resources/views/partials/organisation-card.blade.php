{{-- An organisation in a list. --}}
@inject('urls', 'App\Site\Urls')
@inject('catalog', 'App\Site\Catalog')
@php($city = $catalog->find($organisation->parent_id))
@include('partials.card', [
    'href' => $urls->for($organisation),
    'title' => $organisation->title,
    'image' => $organisation->metadata['imageUrl'] ?? $organisation->metadata['logoUrl'] ?? null,
    'icon' => '🤝',
    'lines' => [$city?->content_type === \App\Site\ContentType::CITY ? $city->title : null, $organisation->tags ? implode(' · ', array_slice($organisation->tags, 0, 3)) : null],
    'summary' => $organisation->summary,
    'draftItem' => $organisation,
])
