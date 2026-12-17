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
<div class="area-main">
    <section class="channel-row" aria-labelledby="latestHeading">
        <div class="row-head"><h2 id="latestHeading">Latest posts</h2></div>
        @if ($posts->isEmpty())
            <p class="row-empty">No posts yet.</p>
        @else
            <div class="card-grid">
                @foreach ($posts as $post)
                    @include('partials.post-card', ['post' => $post, 'blog' => $catalog->find($post->parent_id)])
                @endforeach
            </div>
        @endif
    </section>
    <section class="channel-row" aria-labelledby="allBlogsHeading">
        <div class="row-head"><h2 id="allBlogsHeading">All blogs</h2></div>
        <ul class="link-list link-list-grid">
            @forelse ($blogs as $blog)
                <li><a href="{{ $urls->for($blog) }}"><strong>{{ $blog->title }}</strong></a><span>@include('site.blogs.byline', ['subject' => $catalog->find($blog->parent_id)])</span></li>
            @empty
                <li class="text-muted">No blogs yet.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
