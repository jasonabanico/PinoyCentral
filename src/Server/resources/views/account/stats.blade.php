@extends('layouts.site', ['title' => 'Visitor statistics'])
@php($name = fn ($row) => $items->get($row->item_id)?->title ?? $row->path)
@section('content')
<section class="section section-sm">
    @include('partials.breadcrumb', ['trail' => [['My account', '/account'], ['Visitor statistics', null]]])
    <div class="section-hdr-row">
        <div>
            <h1>Visitor statistics</h1>
            <p class="text-muted">The last {{ $days }} days. Robots and site admins are not counted.</p>
        </div>
        <nav class="hero-actions" aria-label="Period">
            @foreach (\App\Http\Controllers\Account\StatsController::PERIODS as $period)
                <a class="btn btn-sm {{ $period === $days ? 'btn-primary' : 'btn-outline' }}" href="/account/stats?days={{ $period }}" @if ($period === $days) aria-current="page" @endif>{{ $period }} days</a>
            @endforeach
        </nav>
    </div>

    <p class="stats-line"><strong>{{ number_format($totals['visitor']) }}</strong> daily {{ Str::plural('visitor', $totals['visitor']) }} opened <strong>{{ number_format($totals['view']) }}</strong> {{ Str::plural('page', $totals['view']) }} and followed <strong>{{ number_format($totals['click']) }}</strong> {{ Str::plural('link', $totals['click']) }} to a website or tickets.</p>
    <p class="form-hint mb-6">Someone who comes back on another day counts again, because the site does not follow people from day to day.</p>

    <div class="home-columns">
        <div>
            <div class="panel mb-6">
                <div class="panel-header"><h2>Most viewed pages</h2></div>
                <table class="data-table">
                    <thead><tr><th>Page</th><th class="num">Views</th></tr></thead>
                    <tbody>
                    @forelse ($pages as $row)<tr><td><a href="{{ $row->path }}">{{ $name($row) }}</a></td><td class="num">{{ number_format($row->total) }}</td></tr>
                    @empty<tr><td colspan="2" class="text-muted">No visits counted yet.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="panel mb-6">
                <div class="panel-header"><h2>Links followed</h2></div>
                <table class="data-table">
                    <thead><tr><th>From</th><th class="num">Clicks</th></tr></thead>
                    <tbody>
                    @forelse ($links as $row)<tr><td><a href="{{ $row->path }}">{{ $name($row) }}</a></td><td class="num">{{ number_format($row->total) }}</td></tr>
                    @empty<tr><td colspan="2" class="text-muted">No clicks yet.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div>
            <div class="panel mb-6">
                <div class="panel-header"><h2>Where visitors came from</h2></div>
                <table class="data-table">
                    <thead><tr><th>Source</th><th class="num">Visitors</th></tr></thead>
                    <tbody>
                    @forelse ($sources as $source => $total)<tr><td>{{ \App\Site\Stats::SOURCES[$source] ?? $source }}</td><td class="num">{{ number_format($total) }}</td></tr>
                    @empty<tr><td colspan="2" class="text-muted">No visits counted yet.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="panel mb-6">
                <div class="panel-header"><h2>Day by day</h2></div>
                <table class="data-table">
                    <thead><tr><th>Day</th><th class="num">Visitors</th><th class="num">Views</th><th class="num">Clicks</th></tr></thead>
                    <tbody>
                    @forelse ($daily as $day => $row)<tr><td>{{ \Carbon\CarbonImmutable::parse($day)->format('D j M') }}</td><td class="num">{{ number_format($row['visitor'] ?? 0) }}</td><td class="num">{{ number_format($row['view'] ?? 0) }}</td><td class="num">{{ number_format($row['click'] ?? 0) }}</td></tr>
                    @empty<tr><td colspan="4" class="text-muted">No visits counted yet.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
