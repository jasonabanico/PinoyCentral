@extends('site.places._layout')
@inject('urls', 'App\Site\Urls')

@section('channel')
<div class="row-head">
    <h2>Communities in {{ $place->title }}</h2>
    @auth<a class="btn btn-outline btn-sm" href="/account/new/organisation?parent={{ $place->id }}">Add your organisation</a>@endauth
</div>
@include('partials.pill-search', [
    'action' => $urls->channel($place, 'communities'), 'id' => 'communitySearch', 'label' => 'Search communities', 'value' => $query,
    'placeholder' => 'Organisations, clubs, churches, associations',
])
@if ($organisations->isEmpty())
    <p class="text-muted">{{ $query !== '' ? "No organisations match \"{$query}\"." : "No organisations in {$place->title} yet." }}</p>
@else
    <div class="card-grid">
        @foreach ($organisations as $organisation)
            @include('partials.organisation-card', ['organisation' => $organisation])
        @endforeach
    </div>
@endif
@guest<p class="text-muted text-sm mt-4">Run a Filipino organisation in {{ $place->title }}? <a href="/register">Join</a> to list it.</p>@endguest
@endsection
