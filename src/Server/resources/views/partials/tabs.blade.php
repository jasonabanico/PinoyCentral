{{-- The tabs of a profile (see SiteController::sections). Plain links with ?tab=, so each tab has an address. --}}
@php($s = $sections)
@if ($s['articles']->isNotEmpty() || $s['blogs']->isNotEmpty() || $s['canWrite'] || ($alwaysShow ?? false))
    <nav class="profile-tabs" aria-label="Sections of this page">
        <a class="profile-tab" href="{{ $s['path'] }}" @if ($s['tab'] === 'main') aria-current="page" @endif>{{ $s['first'] }}</a>
        @if ($s['articles']->isNotEmpty() || $s['canWrite'])
            <a class="profile-tab" href="{{ $s['path'] }}?tab=articles" @if ($s['tab'] === 'articles') aria-current="page" @endif>Articles <span class="tab-count">{{ $s['articles']->count() }}</span></a>
        @endif
        @if ($s['blogs']->isNotEmpty() || $s['canWrite'])
            <a class="profile-tab" href="{{ $s['path'] }}?tab=blogs" @if ($s['tab'] === 'blogs') aria-current="page" @endif>Blogs <span class="tab-count">{{ $s['blogs']->count() }}</span></a>
        @endif
    </nav>
@endif
