{{-- A community ambassador in a list. $profile --}}
@inject('urls', 'App\Site\Urls')
@include('partials.card', [
    'href' => $urls->for($profile),
    'title' => \App\Site\Members::name($profile),
    'image' => $profile->metadata['imageUrl'] ?? null,
    'icon' => '👋',
    'lines' => ['Community ambassador'],
    'summary' => $profile->summary,
    'draftItem' => $profile,
])
