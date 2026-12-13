@extends('layouts.site', ['title' => 'Blogs'])
@inject('urls', 'App\Site\Urls')
@inject('catalog', 'App\Site\Catalog')

@section('content')
<div class="hub-banner">
    <div class="hub-banner-inner">
        <div>
            <h1>Blogs</h1>
            <p>Written by members, and by the people who run our states, cities, businesses and organisations.</p>
        </div>
        @auth<div><a class="btn btn-outline" href="/account/new/blog">Start a blog</a></div>@endauth
    </div>
</div>
<section class="section section-sm">
    <div class="home-columns">
        <div>
            <h2>Latest posts</h2>
            @forelse ($posts as $post)
                @php($blog = $catalog->find($post->parent_id))
                <article class="page-item">
                    <h3><a href="{{ $urls->for($post) }}">{{ $post->title }}</a></h3>
                    <p class="text-muted text-sm">{{ $blog?->title }} · {{ $post->published_at?->format('j M Y') }}</p>
                    @if ($post->summary)<p>{{ $post->summary }}</p>@endif
                </article>
            @empty
                <p class="text-muted">No posts yet.</p>
            @endforelse
        </div>
        <div>
            <h2>All blogs</h2>
            @forelse ($blogs as $blog)
                <article class="page-item">
                    <h3><a href="{{ $urls->for($blog) }}">{{ $blog->title }}</a></h3>
                    <p class="text-sm">@include('site.blogs.byline', ['subject' => $catalog->find($blog->parent_id)])</p>
                </article>
            @empty
                <p class="text-muted">No blogs yet.</p>
            @endforelse
        </div>
    </div>
</section>
@endsection
