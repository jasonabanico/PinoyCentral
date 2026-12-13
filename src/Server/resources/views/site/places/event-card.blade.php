@inject('urls', 'App\Site\Urls')
@php($start = \App\Site\Calendar::startOf($event))
<a class="event-card" href="{{ $urls->for($event) }}">
    @if ($start)<span class="event-date" aria-hidden="true"><span>{{ $start->format('M') }}</span><strong>{{ $start->format('j') }}</strong></span>@endif
    <span class="event-text">
        <strong>{{ $event->title }}</strong>
        <span class="text-muted text-sm">{{ \App\Site\Calendar::when($event) }}</span>
        @if (! empty($event->metadata['venue']))<span class="text-muted text-sm">📍 {{ $event->metadata['venue'] }}</span>@endif
    </span>
</a>
