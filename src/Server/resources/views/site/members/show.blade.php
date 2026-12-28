@extends('layouts.site', ['title' => $profile->slug, 'description' => $profile->summary, 'pageItem' => $profile])

@section('content')
@include('partials.breadcrumb', ['trail' => [['Members', '/users'], [$profile->slug, null]]])
<section class="profile-hero-bar">
    <div class="profile-logo-big" aria-hidden="true">@if (! empty($profile->metadata['imageUrl']))<img src="{{ \App\Site\Photos::card($profile->metadata['imageUrl']) }}" alt="" />@else{{ mb_strtoupper(mb_substr($profile->slug, 0, 1)) }}@endif</div>
    <div class="profile-hero-info">
        {{-- The username is the public name, so a member's real name can stay out of what they write. --}}
        <h1>{{ $profile->slug }} @include('partials.draft', ['item' => $profile])</h1>
        @if ($profile->summary)<p class="tagline">{{ $profile->summary }}</p>@endif
    </div>
    @if ($canEdit)<div class="profile-hero-actions"><a class="btn btn-outline" href="/account/profile">Edit profile</a></div>@endif
</section>
<div class="area-main">
    @include('partials.tabs', ['sections' => $sections])
    @if ($sections['tab'] === 'main')
        <section class="content-block">
            @if ($profile->content)
                @include('partials.markdown', ['text' => $profile->content])
            @else
                <p class="text-muted">{{ $profile->slug }} has not written about themselves yet.</p>
            @endif
        </section>
        @if ($businesses->isNotEmpty())
            <section class="area-section"><div class="area-section-head"><h2>In the Market</h2></div>
                <div class="biz-grid">@foreach ($businesses as $business)@include('partials.business-card', ['business' => $business])@endforeach</div>
            </section>
        @endif
    @else
        @include('partials.sections', ['sections' => $sections])
    @endif
</div>
@endsection
