@extends('layouts.site', ['title' => 'Members'])
@inject('urls', 'App\Site\Urls')

@section('content')
<div class="hub-banner"><div class="hub-banner-inner"><div><h1>Members</h1><p>The people writing on Pinoy Central.</p></div></div></div>
<section class="section section-sm">
    <div class="hub-grid">
        @forelse ($members as $member)
            <a class="hub-card" href="{{ $urls->for($member) }}">
                <h3>{{ $member->slug }}</h3>
                @if ($member->summary)<p class="text-muted text-sm">{{ $member->summary }}</p>@endif
            </a>
        @empty
            <p class="text-muted">No members yet.</p>
        @endforelse
    </div>
</section>
@endsection
