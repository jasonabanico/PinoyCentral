{{--
    What's Happening: a month calendar of the city's events and what is coming up.
    A first layout, to be reworked when the design for this page arrives.
--}}
@extends('site.places._layout')
@inject('urls', 'App\Site\Urls')
@use('App\Site\Calendar')

@section('channel')
@php($cal = $calendar)
<div class="row-head">
    <h2>What's Happening in {{ $place->title }}</h2>
    @auth<a class="btn btn-outline btn-sm" href="/account/new/event?parent={{ $place->id }}">Add an event</a>@endauth
</div>

<div class="events-layout">
    <section class="calendar" aria-labelledby="calendarMonth">
        <div class="calendar-head">
            <a class="btn btn-outline btn-sm" href="{{ $urls->channel($place, 'whats-happening', ['month' => $cal['previous']]) }}" rel="nofollow">‹ <span class="visually-hidden">Previous month</span></a>
            <h3 id="calendarMonth">{{ $cal['month']->format('F Y') }}</h3>
            <a class="btn btn-outline btn-sm" href="{{ $urls->channel($place, 'whats-happening', ['month' => $cal['next']]) }}" rel="nofollow"><span class="visually-hidden">Next month</span> ›</a>
        </div>
        <table class="calendar-grid">
            <thead><tr>@foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<th scope="col">{{ $d }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($cal['weeks'] as $week)
                <tr>
                    @foreach ($week as $day)
                        <td class="{{ $day['inMonth'] ? '' : 'other-month' }} {{ $day['today'] ? 'today' : '' }} {{ $day['events']->isNotEmpty() ? 'has-events' : '' }}">
                            <span class="day-number">{{ $day['date']->day }}</span>
                            @foreach ($day['events'] as $event)
                                <a class="calendar-event" href="{{ $urls->for($event) }}" title="{{ Calendar::when($event) }}">{{ $event->title }}</a>
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
        @if ($cal['events']->isEmpty())<p class="text-muted text-sm mt-4">Nothing on the calendar for {{ $cal['month']->format('F') }} yet.</p>@endif
    </section>

    <aside class="events-aside" aria-labelledby="upcomingHeading">
        <h3 id="upcomingHeading">Coming up</h3>
        @forelse ($upcoming as $event)
            @include('site.places.event-card', ['event' => $event, 'compact' => true])
        @empty
            <p class="text-muted">No events coming up yet.</p>
        @endforelse
    </aside>
</div>
@if ($reports->isNotEmpty())
    <section class="area-section" aria-labelledby="reportsHeading">
        <div class="row-head"><h2 id="reportsHeading">How it went</h2></div>
        <div class="card-grid">@foreach ($reports as $event)@include('site.places.event-card', ['event' => $event])@endforeach</div>
    </section>
@endif
@endsection
