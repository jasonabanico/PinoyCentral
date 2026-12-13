@extends('layouts.site', ['title' => 'Places'])
@inject('urls', 'App\Site\Urls')

@section('content')
<div class="hub-banner">
    <div class="hub-banner-inner">
        <div>
            <h1>Places</h1>
            <p>Every state and city on Pinoy Central, each with its own Market, organisations, articles and blogs.</p>
        </div>
    </div>
</div>
<section class="section section-sm">
    @forelse ($states as $state)
        <div class="place-group">
            <h2><a href="{{ $urls->for($state) }}">{{ $state->title }}</a></h2>
            <ul class="chips">
                @foreach ($cities->get($state->id, collect()) as $city)
                    <li><a href="{{ $urls->for($city) }}">{{ $city->title }}</a></li>
                @endforeach
            </ul>
        </div>
    @empty
        <p class="text-muted">No places are listed yet.</p>
    @endforelse
</section>
@endsection
