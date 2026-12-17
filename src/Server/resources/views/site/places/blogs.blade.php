@extends('site.places._layout')
@inject('urls', 'App\Site\Urls')

@section('channel')
<section class="channel-row" aria-labelledby="postsHeading">
    <div class="row-head">
        <h2 id="postsHeading">Latest from {{ $place->title }}</h2>
        @if ($canWrite)<a class="btn btn-outline btn-sm" href="/account/new/blog?parent={{ $place->id }}">Start a blog</a>@endif
    </div>
    @if ($posts->isEmpty())
        <p class="row-empty">No posts yet. {{ $place->title }}'s blogs will show here.</p>
    @else
        <div class="card-grid">
            @foreach ($posts as $post)
                @include('partials.post-card', ['post' => $post, 'blog' => $blogsById->get($post->parent_id)])
            @endforeach
        </div>
    @endif
</section>

<div class="home-columns channel-row">
    <section aria-labelledby="blogsHeading">
        <div class="row-head"><h2 id="blogsHeading">Blogs</h2></div>
        <ul class="link-list">
            @forelse ($blogs as $blog)
                <li><a href="{{ $urls->for($blog) }}"><strong>{{ $blog->title }}</strong> @include('partials.draft', ['item' => $blog])</a>@if ($blog->summary)<span>{{ $blog->summary }}</span>@endif</li>
            @empty
                <li class="text-muted">No blogs yet.</li>
            @endforelse
        </ul>
    </section>
    @if ($articles->isNotEmpty() || $canWrite)
        <section aria-labelledby="articlesHeading">
            <div class="row-head">
                <h2 id="articlesHeading">About {{ $place->title }}</h2>
                @if ($canWrite)<a class="btn btn-outline btn-sm" href="/account/new/article?parent={{ $place->id }}">Write an article</a>@endif
            </div>
            <ul class="link-list">
                @forelse ($articles as $article)
                    <li><a href="{{ $urls->for($article) }}"><strong>{{ $article->title }}</strong> @include('partials.draft', ['item' => $article])</a>@if ($article->summary)<span>{{ $article->summary }}</span>@endif</li>
                @empty
                    <li class="text-muted">No articles yet.</li>
                @endforelse
            </ul>
        </section>
    @endif
</div>
@endsection
