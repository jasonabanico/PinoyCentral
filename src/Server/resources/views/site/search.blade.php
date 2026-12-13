@extends('layouts.site', ['title' => $query !== '' ? "Search: {$query}" : 'Search'])

@section('content')
<section class="section section-sm reading">
    <h1>Search Pinoy Central</h1>
    <form class="search-bar" action="/search" method="get" role="search">
        <label class="visually-hidden" for="q">Search</label>
        <input id="q" class="form-control" type="search" name="q" value="{{ $query }}" placeholder="Businesses, organisations, articles, posts" />
        <button class="btn btn-primary" type="submit">Search</button>
    </form>
    @if ($query !== '')
        <p class="result-summary">{{ $results->count() }} {{ Str::plural('result', $results->count()) }} for “{{ $query }}”</p>
        @foreach ($results as $r)
            <article class="page-item">
                <p class="text-muted text-sm">{{ \App\Site\ContentType::label($r['item']->content_type) }}</p>
                <h2><a href="{{ $r['url'] }}">{{ $r['item']->title }}</a></h2>
                @if ($r['item']->summary)<p>{{ $r['item']->summary }}</p>@endif
            </article>
        @endforeach
    @endif
</section>
@endsection
