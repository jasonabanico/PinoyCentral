{{--
    A photo-first card (Airbnb's listing card): a rounded picture plate, then the title and a few quiet lines.
    The whole card is one link. Without a picture, the plate is a brand-colour tile with an icon or a date.

    $href, $title, $image (https URL or null), $icon (emoji), $date (Carbon or null: shows a date on the plate),
    $badge (short text over the plate, or null), $lines (array of strings under the title), $summary, $draftItem,
    $compact (true: a small plate beside the text, for side lists).
--}}
@php
    $tone = 1 + (crc32($href) % 4);
    $image = $image ?? null;
    $date = $date ?? null;
@endphp
<a class="card{{ ! empty($compact) ? ' card-compact' : '' }}" href="{{ $href }}">
    <span class="card-plate tone-{{ $tone }}" aria-hidden="true">
        @if ($image)
            <img src="{{ \App\Site\Photos::card($image) }}" alt="" loading="lazy" />
        @elseif ($date)
            <span class="plate-date"><span>{{ $date->format('M') }}</span><strong>{{ $date->format('j') }}</strong><span>{{ $date->format('D') }}</span></span>
        @else
            <span class="plate-icon">{{ $icon ?? '✨' }}</span>
        @endif
        @if (! empty($badge))<span class="card-badge">{{ $badge }}</span>@endif
    </span>
    <span class="card-body">
        <span class="card-title">{{ $title }}@if (! empty($draftItem)) @include('partials.draft', ['item' => $draftItem])@endif</span>
        @foreach (array_filter($lines ?? []) as $line)<span class="card-line">{{ $line }}</span>@endforeach
        @if (! empty($summary))<span class="card-summary">{{ $summary }}</span>@endif
    </span>
</a>
