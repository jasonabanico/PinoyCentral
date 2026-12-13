@extends('layouts.site', ['title' => 'Organisations'])
@inject('urls', 'App\Site\Urls')
@inject('catalog', 'App\Site\Catalog')

@section('content')
<div class="hub-banner">
    <div class="hub-banner-inner">
        <div>
            <h1>Organisations</h1>
            <p>Filipino associations, community groups, churches and clubs.</p>
        </div>
        @auth<div><a class="btn btn-outline" href="/account/new/organisation">Add an organisation</a></div>@endauth
    </div>
</div>
<section class="section section-sm">
    @if ($organisations->isEmpty())
        <p class="text-muted">No organisations are listed yet.</p>
    @else
        <div class="hub-grid">
            @foreach ($organisations as $organisation)
                @php($city = $catalog->find($organisation->parent_id))
                <a href="{{ $urls->for($organisation) }}" class="hub-card">
                    @if ($city)<p class="count">{{ $city->title }}</p>@endif
                    <h3>{{ $organisation->title }}</h3>
                    @if ($organisation->summary)<p class="text-muted text-sm">{{ $organisation->summary }}</p>@endif
                </a>
            @endforeach
        </div>
    @endif
</section>
@endsection
