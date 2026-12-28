@use('App\Site\ContentType')
@use('App\Site\Members')
@inject('urls', 'App\Site\Urls')
@inject('catalog', 'App\Site\Catalog')
@php($name = Members::name($profile))
@php($isAmbassador = Members::isAmbassador($profile))
@extends('layouts.site', ['title' => $name, 'description' => $profile->summary, 'pageItem' => $profile])

@section('content')
@include('partials.breadcrumb', ['trail' => [$isAmbassador ? ['Community ambassadors', '/ambassadors'] : ['Members', '/users'], [$name, null]]])
<section class="profile-hero-bar">
    <div class="profile-logo-big" aria-hidden="true">@if (! empty($profile->metadata['imageUrl']))<img src="{{ \App\Site\Photos::card($profile->metadata['imageUrl']) }}" alt="" />@else{{ mb_strtoupper(mb_substr($name, 0, 1)) }}@endif</div>
    <div class="profile-hero-info">
        @if ($isAmbassador)<p class="hero-mark">Community ambassador</p>@endif
        {{-- A member's public name is their username, so their real name can stay out of what they write. See App\Site\Members. --}}
        <h1>{{ $name }} @include('partials.draft', ['item' => $profile])</h1>
        @if ($profile->summary)<p class="tagline">{{ $profile->summary }}</p>@endif
    </div>
    @if (auth()->id() !== null && $profile->owner_id === (string) auth()->id())<div class="profile-hero-actions"><a class="btn btn-outline" href="/account/profile">Edit profile</a></div>@endif
</section>
<div class="area-main">
    @include('partials.tabs', ['sections' => $sections])
    @if ($sections['tab'] === 'main')
        <section class="content-block">
            @if ($profile->content)
                @include('partials.markdown', ['text' => $profile->content])
            @else
                <p class="text-muted">{{ $name }} has not written about themselves yet.</p>
            @endif
            @include('partials.social', ['item' => $profile])
        </section>
        @if ($stories->isNotEmpty())
            <section class="area-section" aria-labelledby="storiesHeading">
                <div class="row-head"><h2 id="storiesHeading">Latest stories</h2></div>
                <div class="card-grid">
                    @foreach ($stories as $story)
                        @php($about = $catalog->find($story->parent_id))
                        @include('partials.card', [
                            'href' => $urls->for($story), 'title' => $story->title, 'image' => $story->metadata['imageUrl'] ?? null, 'icon' => '✍️',
                            'lines' => [collect([$about?->content_type === ContentType::PROFILE ? null : $about?->title, $story->published_at?->format('j M Y')])->filter()->implode(' · ')],
                            'summary' => $story->summary, 'draftItem' => $story, 'date' => null, 'badge' => null,
                        ])
                    @endforeach
                </div>
            </section>
        @endif
        @if ($isAmbassador)@include('partials.events', ['events' => $events])@endif
        @if ($businesses->isNotEmpty())
            <section class="area-section"><div class="area-section-head"><h2>In the Market</h2></div>
                <div class="biz-grid">@foreach ($businesses as $business)@include('partials.business-card', ['business' => $business])@endforeach</div>
            </section>
        @endif
        @if ($isAdmin)
            <section class="area-section panel panel-body" aria-labelledby="ambassadorHeading">
                <h2 id="ambassadorHeading">Ambassador (site admins only)</h2>
                <form method="post" action="/account/ambassadors/{{ $profile->id }}">
                    @csrf @method('put')
                    <div class="form-group">
                        <label for="display_name">Name to show</label>
                        <input class="form-control" id="display_name" name="display_name" value="{{ old('display_name', $profile->metadata['displayName'] ?? null) }}" maxlength="100" placeholder="{{ $profile->slug }}" />
                        <p class="form-hint">Replaces the username on their page and stories. Check that they agree to it first. Left empty, the username shows.</p>
                        @include('partials.field-error', ['name' => 'display_name'])
                    </div>
                    <button class="btn btn-primary" name="ambassador" value="1">{{ $isAmbassador ? 'Save name' : 'Make a community ambassador' }}</button>
                    @if ($isAmbassador)<button class="btn btn-outline" name="ambassador" value="0">Stop being an ambassador</button>@endif
                </form>
            </section>
        @endif
    @else
        @include('partials.sections', ['sections' => $sections])
    @endif
</div>
@endsection
