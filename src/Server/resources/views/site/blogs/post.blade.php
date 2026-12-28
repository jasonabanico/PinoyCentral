@extends('layouts.site', ['title' => $post->title, 'description' => $post->summary, 'pageItem' => $post])
@inject('urls', 'App\Site\Urls')

@section('content')
@include('partials.breadcrumb', ['trail' => [['Blogs', '/blogs'], [$blog->title, $urls->for($blog)], [$post->title, null]]])
<article class="section section-sm reading">
    <header class="post-head">
        <h1>{{ $post->title }} @include('partials.draft', ['item' => $post])</h1>
        <p class="text-muted">
            {{ ($post->published_at ?? $post->created_at)->format('j F Y') }}
            @if ($author) · by @if ($author['url'])<a href="{{ $author['url'] }}">{{ $author['name'] }}</a>@else{{ $author['name'] }}@endif @endif
            · in <a href="{{ $urls->for($blog) }}">{{ $blog->title }}</a>
        </p>
        @if ($canEdit)<p><a class="btn btn-outline btn-sm" href="/account/items/{{ $post->id }}/edit">Edit post</a></p>@endif
    </header>
    @include('partials.cover', ['item' => $post])
    <div class="content-block">@include('partials.markdown', ['text' => $post->content])</div>
    @if ($post->tags)
        <ul class="pill-list" aria-label="Tags">@foreach ($post->tags as $tag)<li class="pill">{{ $tag }}</li>@endforeach</ul>
    @endif
    @include('partials.gallery', ['item' => $post])
    @include('partials.share', ['item' => $post])
    @if ($others->isNotEmpty())
        <footer class="post-foot">
            <h2>More from {{ $blog->title }}</h2>
            <ul class="post-foot-links">@foreach ($others as $other)<li><a href="{{ $urls->for($other) }}">{{ $other->title }}</a></li>@endforeach</ul>
        </footer>
    @endif
</article>
@endsection
