@extends('layouts.site', ['title' => $blog->title, 'description' => $blog->summary, 'pageItem' => $blog])
@inject('urls', 'App\Site\Urls')

@section('content')
@include('partials.breadcrumb', ['trail' => [['Blogs', '/blogs'], [$blog->title, null]]])
<div class="hub-banner">
    <div class="hub-banner-inner">
        <div>
            <h1>{{ $blog->title }} @include('partials.draft', ['item' => $blog])</h1>
            @if ($blog->summary)<p>{{ $blog->summary }}</p>@endif
            <p class="text-sm">@include('site.blogs.byline', ['subject' => $subject])</p>
        </div>
        @if ($canEdit)
            <div class="hero-actions">
                <a class="btn btn-primary" href="/account/new/blog-post?parent={{ $blog->id }}">New post</a>
                <a class="btn btn-outline" href="/account/items/{{ $blog->id }}/edit">Edit blog</a>
            </div>
        @endif
    </div>
</div>
<section class="section section-sm reading">
    @if ($blog->content)<div class="blog-intro">@include('partials.markdown', ['text' => $blog->content])</div>@endif
    @forelse ($posts as $post)
        <article class="page-item">
            <h2><a href="{{ $urls->for($post) }}">{{ $post->title }}</a> @include('partials.draft', ['item' => $post])</h2>
            <p class="text-muted text-sm">
                {{ ($post->published_at ?? $post->created_at)->format('j M Y') }}
                @if ($a = $authors[$post->owner_id] ?? null) · by @if ($a['url'])<a href="{{ $a['url'] }}">{{ $a['name'] }}</a>@else{{ $a['name'] }}@endif @endif
            </p>
            @if ($post->summary)<p>{{ $post->summary }}</p>@endif
        </article>
    @empty
        <p class="text-muted">No posts yet.</p>
    @endforelse
</section>
@endsection
