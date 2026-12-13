@extends('site.places._layout')
@inject('urls', 'App\Site\Urls')

@section('channel')
<div class="home-columns">
    <section aria-labelledby="postsHeading">
        <div class="section-hdr-row">
            <h2 id="postsHeading">Latest from {{ $place->title }}</h2>
            @if ($canWrite)<a class="btn btn-outline btn-sm" href="/account/new/blog?parent={{ $place->id }}">Start a blog</a>@endif
        </div>
        @forelse ($posts as $post)
            @php($blog = $blogsById->get($post->parent_id))
            <article class="post-item">
                <h3><a href="{{ $urls->for($post) }}">{{ $post->title }}</a></h3>
                <p class="text-muted text-sm">
                    @if ($blog)<a href="{{ $urls->for($blog) }}">{{ $blog->title }}</a> · @endif
                    @if ($author = $authors[$post->owner_id] ?? null)by @if ($author['url'])<a href="{{ $author['url'] }}">{{ $author['name'] }}</a>@else{{ $author['name'] }}@endif · @endif
                    {{ $post->published_at?->format('j M Y') }}
                </p>
                @if ($post->summary)<p>{{ $post->summary }}</p>@endif
            </article>
        @empty
            <p class="text-muted">No posts yet. {{ $place->title }}'s blogs will show here.</p>
        @endforelse
    </section>
    <aside>
        <section class="mb-6" aria-labelledby="blogsHeading">
            <h2 id="blogsHeading">Blogs</h2>
            @forelse ($blogs as $blog)
                <article class="post-item">
                    <h3><a href="{{ $urls->for($blog) }}">{{ $blog->title }}</a> @include('partials.draft', ['item' => $blog])</h3>
                    @if ($blog->summary)<p class="text-muted text-sm">{{ $blog->summary }}</p>@endif
                </article>
            @empty
                <p class="text-muted">No blogs yet.</p>
            @endforelse
        </section>
        @if ($articles->isNotEmpty() || $canWrite)
            <section aria-labelledby="articlesHeading">
                <div class="section-hdr-row">
                    <h2 id="articlesHeading">About {{ $place->title }}</h2>
                    @if ($canWrite)<a class="btn btn-outline btn-sm" href="/account/new/article?parent={{ $place->id }}">Write an article</a>@endif
                </div>
                <ul class="side-list">
                    @forelse ($articles as $article)
                        <li><a href="{{ $urls->for($article) }}">{{ $article->title }}</a> @include('partials.draft', ['item' => $article])</li>
                    @empty
                        <li class="text-muted">No articles yet.</li>
                    @endforelse
                </ul>
            </section>
        @endif
    </aside>
</div>
@endsection
