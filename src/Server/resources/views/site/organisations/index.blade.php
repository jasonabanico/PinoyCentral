@extends('layouts.site', ['title' => 'Organisations'])
@inject('urls', 'App\Site\Urls')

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
        <div class="card-grid">
            @foreach ($organisations as $organisation)
                @include('partials.organisation-card', ['organisation' => $organisation])
            @endforeach
        </div>
    @endif
</section>
@endsection
