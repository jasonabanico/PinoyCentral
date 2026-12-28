@extends('layouts.site', ['title' => $business->title, 'description' => $business->summary, 'pageItem' => $business])
@inject('urls', 'App\Site\Urls')

@php
    $m = $business->metadata;
    $logo = $m['logoUrl'] ?? null;
    $old = fn ($k) => old($k);
    $errorsBag = $errors->getBag('enquiry');
@endphp

@section('content')
@include('partials.breadcrumb', ['trail' => [['Market', '/market'], [$state->title, $urls->market($state)], [$city->title, $urls->market($state, $city)], [$business->title, null]]])

<section class="profile-hero-bar">
    <div class="profile-logo-big" aria-hidden="true">@if ($logo)<img src="{{ $logo }}" alt="" />@else{{ $categories[0]['icon'] ?? '🏪' }}@endif</div>
    <div class="profile-hero-info">
        <h1>{{ $business->title }} @include('partials.draft', ['item' => $business])</h1>
        @if ($business->summary)<p class="tagline">{{ $business->summary }}</p>@endif
        <p class="profile-meta">
            <span>📍 <a href="{{ $urls->for($city) }}">{{ $city->title }}</a>, {{ $state->title }}</span>
            @foreach ($categories as $c)<span><a href="{{ $urls->market($state, $city, ['category' => $c['slug']]) }}">{{ $c['icon'] }} {{ $c['name'] }}</a></span>@endforeach
        </p>
    </div>
    <div class="profile-hero-actions">
        @if (! empty($m['contactEmail']))<a class="btn btn-primary" href="#contact">Contact</a>@endif
        @if (! empty($m['website']))<a class="btn btn-outline" href="/out/{{ $business->id }}" rel="nofollow noopener" target="_blank">Website</a>@endif
        @if ($canEdit)<a class="btn btn-outline" href="/account/items/{{ $business->id }}/edit">Edit</a>@endif
    </div>
</section>

<div class="area-main">
    @include('partials.tabs', ['sections' => $sections])

    @if ($sections['tab'] === 'main')
        {{-- Airbnb's listing detail: the story and details on the left, a sticky contact card on the right. --}}
        <div class="detail-layout">
            <div class="detail-main">
                @include('partials.cover', ['item' => $business])
                <section class="detail-section">
                    <h2>About {{ $business->title }}</h2>
                    @include('partials.markdown', ['text' => $business->content ?: $business->summary])
                    @if ($business->tags)
                        <ul class="pill-list" aria-label="Tags">@foreach ($business->tags as $tag)<li class="pill">{{ $tag }}</li>@endforeach</ul>
                    @endif
                </section>

                @if (! empty($m['address']) || ! empty($m['contactPhone']) || ! empty($m['website']) || $categories)
                    <section class="detail-section" aria-labelledby="detailsHeading">
                        <h2 id="detailsHeading">Details</h2>
                        <ul class="amenity-list">
                            @if (! empty($m['address']))<li><span class="amenity-icon" aria-hidden="true">📍</span>{{ $m['address'] }}</li>@endif
                            @if (! empty($m['contactPhone']))<li><span class="amenity-icon" aria-hidden="true">📞</span><a href="tel:{{ preg_replace('/[^0-9+]/', '', $m['contactPhone']) }}">{{ $m['contactPhone'] }}</a></li>@endif
                            @if (! empty($m['website']))<li><span class="amenity-icon" aria-hidden="true">🌐</span><a href="/out/{{ $business->id }}" rel="nofollow noopener" target="_blank">{{ parse_url($m['website'], PHP_URL_HOST) ?: $m['website'] }}</a></li>@endif
                            @foreach ($categories as $c)<li><span class="amenity-icon" aria-hidden="true">{{ $c['icon'] }}</span><a href="{{ $urls->market($state, $city, ['category' => $c['slug']]) }}">{{ $c['name'] }}</a></li>@endforeach
                        </ul>
                    </section>
                @endif

                @include('partials.gallery', ['item' => $business])

                @if ($organisations->isNotEmpty())
                    <section class="detail-section" aria-labelledby="memberOfHeading">
                        <h2 id="memberOfHeading">Member of</h2>
                        <ul class="link-list">@foreach ($organisations as $o)<li><a href="{{ $urls->for($o) }}"><strong>{{ $o->title }}</strong></a>@if ($o->summary)<span>{{ $o->summary }}</span>@endif</li>@endforeach</ul>
                    </section>
                @endif
                @include('partials.social', ['item' => $business])
                @include('partials.share', ['item' => $business])
            </div>

            <aside class="detail-rail">
                @if (! empty($m['contactEmail']))
                    <section class="rail-card enquiry-card" id="contact" aria-labelledby="contactHeading">
                        <h2 id="contactHeading">Contact {{ $business->title }}</h2>
                        @if ($sent)
                            <p class="enquiry-sent" role="status">Thanks, your message was sent. {{ $business->title }} will reply to the email address you gave.</p>
                        @else
                            <form method="post" action="{{ $urls->for($business) }}/contact">
                                @csrf
                                @if ($errorsBag->has('send'))<p class="text-danger">{{ $errorsBag->first('send') }}</p>@endif
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="enqName">Your name</label>
                                        <input class="form-control" id="enqName" name="name" value="{{ old('name') }}" required maxlength="100" />
                                        @if ($errorsBag->has('name'))<p class="text-danger">{{ $errorsBag->first('name') }}</p>@endif
                                    </div>
                                    <div class="form-group">
                                        <label for="enqEmail">Your email</label>
                                        <input class="form-control" id="enqEmail" name="email" type="email" value="{{ old('email') }}" required />
                                        @if ($errorsBag->has('email'))<p class="text-danger">{{ $errorsBag->first('email') }}</p>@endif
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="enqCategory">What is it about?</label>
                                    <select class="form-control" id="enqCategory" name="category" required>
                                        <option value="">Choose…</option>
                                        @foreach ($enquiryCategories as $option)<option @selected(old('category') === $option)>{{ $option }}</option>@endforeach
                                    </select>
                                    @if ($errorsBag->has('category'))<p class="text-danger">{{ $errorsBag->first('category') }}</p>@endif
                                </div>
                                <div class="form-group">
                                    <label for="enqMessage">Message</label>
                                    <textarea class="form-control" id="enqMessage" name="message" rows="5" required maxlength="4000">{{ old('message') }}</textarea>
                                    @if ($errorsBag->has('message'))<p class="text-danger">{{ $errorsBag->first('message') }}</p>@endif
                                </div>
                                <div class="hp-field" aria-hidden="true"><label for="enqWebsite">Leave this empty</label><input id="enqWebsite" name="website" tabindex="-1" autocomplete="off" /></div>
                                <p class="form-hint">Your message goes to {{ $business->title }} by email. Their address is not shown on this page.</p>
                                <button class="btn btn-primary" type="submit">Send message</button>
                            </form>
                        @endif
                    </section>
                @else
                    <div class="rail-card">
                        <h2>{{ $business->title }}</h2>
                        <p class="text-muted">📍 {{ $city->title }}, {{ $state->title }}</p>
                        @if (! empty($m['website']))<a class="btn btn-primary w-full" href="/out/{{ $business->id }}" rel="nofollow noopener" target="_blank">Visit their website</a>@endif
                    </div>
                @endif
            </aside>
        </div>
        @include('partials.events', ['events' => $events, 'addUrl' => $canEdit ? '/account/new/event?'.http_build_query(['parent' => $city->id, 'host' => $business->id]) : null])
    @else
        @include('partials.sections', ['sections' => $sections])
    @endif
</div>
@endsection
