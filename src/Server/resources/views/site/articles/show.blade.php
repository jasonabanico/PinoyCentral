@extends('layouts.site', ['title' => $article->title, 'description' => $article->summary])
@inject('urls', 'App\Site\Urls')

@section('content')
@include('partials.breadcrumb', ['trail' => $trail])
<div class="page-layout">
    <article class="reading">
        <h1>{{ $article->title }} @include('partials.draft', ['item' => $article])</h1>
        @if ($article->summary)<p class="lead">{{ $article->summary }}</p>@endif
        @if ($canEdit)<p><a class="btn btn-outline btn-sm" href="/account/items/{{ $article->id }}/edit">Edit article</a></p>@endif
        <div class="content-block">@include('partials.markdown', ['text' => $article->content])</div>
    </article>
    @if ($others->count() > 1)
        <aside class="page-aside" aria-label="Articles">
            <h2>Articles</h2>
            <ul class="page-list">
                @foreach ($others as $other)
                    <li @if ($other->id === $article->id) aria-current="page" @endif><a href="{{ $urls->for($other) }}">{{ $other->title }}</a></li>
                @endforeach
            </ul>
        </aside>
    @endif
</div>
@endsection
