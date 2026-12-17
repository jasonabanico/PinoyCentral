{{-- A blog post in a list. $post, $blog (its blog, or null). --}}
@inject('urls', 'App\Site\Urls')
@include('partials.card', [
    'href' => $urls->for($post),
    'title' => $post->title,
    'image' => $post->metadata['imageUrl'] ?? null,
    'icon' => '✍️',
    'lines' => [collect([$blog?->title, $post->published_at?->format('j M Y')])->filter()->implode(' · ')],
    'summary' => $post->summary,
    'draftItem' => $post,
])
