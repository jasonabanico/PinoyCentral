@extends('site.places._layout')
@inject('urls', 'App\Site\Urls')

@section('channel')
<div class="section-hdr-row">
    <h2>Communities in {{ $place->title }}</h2>
    @auth<a class="btn btn-outline btn-sm" href="/account/new/organisation?parent={{ $place->id }}">Add your organisation</a>@endauth
</div>
<form class="channel-search" action="{{ $urls->channel($place, 'communities') }}" method="get" role="search">
    <label class="visually-hidden" for="communitySearch">Search communities</label>
    <input id="communitySearch" class="form-control" type="search" name="q" value="{{ $query }}" placeholder="Search organisations, clubs, churches, associations" />
    <button class="btn btn-primary" type="submit">Search</button>
</form>
@if ($organisations->isEmpty())
    <p class="text-muted">{{ $query !== '' ? "No organisations match \"{$query}\"." : "No organisations in {$place->title} yet." }}</p>
@else
    <div class="hub-grid">
        @foreach ($organisations as $organisation)
            <a href="{{ $urls->for($organisation) }}" class="hub-card">
                <h3>{{ $organisation->title }}</h3>
                @if ($organisation->summary)<p class="text-muted text-sm">{{ $organisation->summary }}</p>@endif
            </a>
        @endforeach
    </div>
@endif
@guest<p class="text-muted text-sm mt-4">Run a Filipino organisation in {{ $place->title }}? <a href="/register">Join</a> to list it.</p>@endguest
@endsection
