{{-- The events of an organisation, business or ambassador (SiteController::eventsOf). $addUrl: where "Add an event" goes, or null. --}}
@if ($events['coming']->isNotEmpty() || ! empty($addUrl))
    <section class="area-section" aria-labelledby="comingHeading">
        <div class="row-head">
            <h2 id="comingHeading">Coming up</h2>
            @if (! empty($addUrl))<a class="btn btn-outline btn-sm" href="{{ $addUrl }}">Add an event</a>@endif
        </div>
        @if ($events['coming']->isEmpty())<p class="text-muted">No events coming up yet.</p>@endif
        <div class="card-grid">@foreach ($events['coming'] as $event)@include('site.places.event-card', ['event' => $event])@endforeach</div>
    </section>
@endif
@if ($events['past']->isNotEmpty())
    <section class="area-section" aria-labelledby="pastHeading">
        <div class="row-head"><h2 id="pastHeading">Past events</h2></div>
        <div class="card-grid">@foreach ($events['past']->take(12) as $event)@include('site.places.event-card', ['event' => $event])@endforeach</div>
    </section>
@endif
