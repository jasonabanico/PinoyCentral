{{-- An event in a list: a photo-first card with its date on the plate when it has no picture. --}}
@inject('urls', 'App\Site\Urls')
@php($start = \App\Site\Calendar::startOf($event))
@include('partials.card', [
    'href' => $urls->for($event),
    'title' => $event->title,
    'image' => $event->metadata['imageUrl'] ?? null,
    'date' => $start,
    'icon' => '🎉',
    'badge' => \App\Site\Events::isOver($event) ? null : ($event->metadata['price'] ?? null),
    'lines' => [\App\Site\Events::isCoBranded($event) ? 'A Pinoy Central event' : null, \App\Site\Calendar::when($event), $event->metadata['venue'] ?? null],
    'draftItem' => $event,
    'compact' => $compact ?? false,
])
