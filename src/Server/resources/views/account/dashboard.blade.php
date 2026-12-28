@extends('layouts.site', ['title' => 'My account'])
@php($label = fn ($item) => \App\Site\ContentType::label($item->content_type))

@section('content')
<section class="section section-sm">
    <div class="section-hdr-row">
        <div>
            <h1>Kumusta, {{ $profile?->slug ?? $user->name }}!</h1>
            <p class="text-muted">Everything you run on Pinoy Central.@if ($user->is_admin) You are a site admin.@endif</p>
        </div>
        <div class="hero-actions">
            <a class="btn btn-primary" href="/account/new/business">List a business</a>
            <a class="btn btn-outline" href="/account/new/organisation">Add an organisation</a>
            <a class="btn btn-outline" href="/account/new/event">Add an event</a>
            @if ($user->is_admin)<a class="btn btn-outline" href="/account/stats">Visitor statistics</a>@endif
        </div>
    </div>

    @error('delete')<p class="text-danger">{{ $message }}</p>@enderror

    @if ($user->is_admin && $review->isNotEmpty())
        <div class="panel mb-6">
            <div class="panel-header"><h2>Waiting for review</h2></div>
            <div class="panel-body">
                <table class="data-table">
                    <thead><tr><th>Name</th><th>Type</th><th>Listed</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($review as $item)
                        <tr>
                            <td><a href="/account/items/{{ $item->id }}/edit">{{ $item->title }}</a></td>
                            <td>{{ $label($item) }}</td>
                            <td>{{ $item->created_at->format('j M Y') }}</td>
                            <td><form method="post" action="/account/items/{{ $item->id }}/approve">@csrf<button class="btn btn-primary btn-sm">Approve</button></form></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="home-columns">
        <div>
            <div class="panel mb-6">
                <div class="panel-header"><h2>Your profile</h2></div>
                <div class="panel-body">
                    @if ($profile)
                        <p><a href="{{ $urls->for($profile) }}">/users/{{ $profile->slug }}</a> @include('partials.draft', ['item' => $profile])</p>
                    @endif
                    <p><a class="btn btn-outline btn-sm" href="/account/profile">Edit profile</a></p>
                </div>
            </div>

            <div class="panel mb-6">
                <div class="panel-header"><h2>Your listings, organisations and events</h2></div>
                <div class="panel-body">
                    @forelse ($listings as $item)
                        <p>
                            <a href="/account/items/{{ $item->id }}/edit">{{ $item->title }}</a>
                            <span class="text-muted text-sm">· {{ $label($item) }}</span>
                            @if (($item->metadata['approved'] ?? false) !== true)<span class="status-pill status-pending">Awaiting review</span>
                            @else @include('partials.draft', ['item' => $item]) @endif
                        </p>
                    @empty
                        <p class="text-muted">Nothing yet. <a href="/account/new/business">List your business</a> in the Market.</p>
                    @endforelse
                </div>
            </div>

            @if ($user->is_admin || $partners->isNotEmpty())
                <div class="panel mb-6">
                    <div class="panel-header"><h2>Partners</h2></div>
                    <div class="panel-body">
                        @forelse ($partners as $partner)
                            <p><a href="/account/items/{{ $partner->id }}/edit">{{ $partner->title }}</a> @include('partials.draft', ['item' => $partner])</p>
                        @empty
                            <p class="text-muted">No partners yet.</p>
                        @endforelse
                        @if ($user->is_admin)<p><a class="btn btn-outline btn-sm" href="/account/new/partner">Add a partner</a></p>@endif
                    </div>
                </div>
            @endif

            @if ($user->is_admin)
                <div class="panel mb-6">
                    <div class="panel-header"><h2>States and cities</h2></div>
                    <div class="panel-body">
                        @foreach ($states as $state)
                            <p><strong><a href="/account/items/{{ $state->id }}/edit">{{ $state->title }}</a></strong> @include('partials.draft', ['item' => $state])
                                · <a href="/account/new/city?parent={{ $state->id }}">Add a city</a></p>
                            <ul class="chips mb-4">
                                @foreach ($cities->get($state->id, collect()) as $city)
                                    <li><a href="/account/items/{{ $city->id }}/edit">{{ $city->title }}</a></li>
                                @endforeach
                            </ul>
                        @endforeach
                        <p><a class="btn btn-outline btn-sm" href="/account/new/state">Add a state</a></p>
                    </div>
                </div>
            @elseif ($places->isNotEmpty())
                <div class="panel mb-6">
                    <div class="panel-header"><h2>Places you manage</h2></div>
                    <div class="panel-body">
                        @foreach ($places as $place)<p><a href="/account/items/{{ $place->id }}/edit">{{ $place->title }}</a> <span class="text-muted text-sm">· {{ $label($place) }}</span></p>@endforeach
                    </div>
                </div>
            @endif
        </div>

        <div>
            <div class="panel mb-6">
                <div class="panel-header"><h2>Articles and blogs</h2></div>
                <div class="panel-body">
                    @foreach ($subjects as $subject)
                        @php($items = $writing->get($subject->id, collect()))
                        <div class="mb-4">
                            <p><strong>{{ $subject->content_type === 'profile' ? 'Yours' : $subject->title }}</strong>
                                <span class="text-muted text-sm">· {{ $label($subject) }}</span></p>
                            <ul class="side-list">
                                @foreach ($items as $item)
                                    <li><a href="/account/items/{{ $item->id }}/edit">{{ $item->title }}</a> <span class="text-muted text-sm">{{ $label($item) }}</span> @include('partials.draft', ['item' => $item])</li>
                                @endforeach
                            </ul>
                            <p class="text-sm"><a href="/account/new/article?parent={{ $subject->id }}">Write an article</a>@if ($subject->content_type !== 'event') · <a href="/account/new/blog?parent={{ $subject->id }}">Start a blog</a>@endif</p>
                        </div>
                    @endforeach
                </div>
            </div>
            <p class="text-muted text-sm">The RegalCms admin for raw content is at <a href="/admin/">/admin</a>.</p>
        </div>
    </div>
</section>
@endsection
