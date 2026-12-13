<?php

namespace App\Site;

use App\Models\Item;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The What's Happening calendar of a city or state: a month of weeks (Monday first) with the events on each day,
 * and the events coming up. Event times are wall-clock times in config('site.timezone').
 */
class Calendar
{
    public const FORMAT = 'Y-m-d\TH:i';

    public function __construct(private readonly Catalog $catalog) {}

    public static function timezone(): string
    {
        return (string) config('site.timezone', 'Australia/Melbourne');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::timezone());
    }

    /** The month asked for as "2026-12", or this month. */
    public static function monthOf(?string $asked): CarbonImmutable
    {
        if (is_string($asked) && preg_match('/^(20\d\d)-(0[1-9]|1[0-2])$/', $asked, $m)) {
            return CarbonImmutable::create((int) $m[1], (int) $m[2], 1, 0, 0, 0, self::timezone());
        }

        return self::now()->startOfMonth();
    }

    public static function startOf(Item $event): ?CarbonImmutable
    {
        return self::parse($event->metadata['startsAt'] ?? null);
    }

    public static function endOf(Item $event): ?CarbonImmutable
    {
        return self::parse($event->metadata['endsAt'] ?? null);
    }

    public static function parse(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        $date = CarbonImmutable::createFromFormat(self::FORMAT, $value, self::timezone());

        return $date === false ? null : $date;
    }

    /** "Sat 24 Dec 2026, 6:00 pm – 11:00 pm", for an event page or list. */
    public static function when(Item $event): string
    {
        $start = self::startOf($event);
        if ($start === null) {
            return '';
        }
        $end = self::endOf($event);
        $text = $start->format('D j M Y, g:i a');
        if ($end !== null) {
            $text .= ' – '.($end->isSameDay($start) ? $end->format('g:i a') : $end->format('D j M Y, g:i a'));
        }

        return $text;
    }

    /**
     * @return array{month: CarbonImmutable, previous: string, next: string, weeks: array<int, array<int, array{date: CarbonImmutable,
     *     inMonth: bool, today: bool, events: Collection}>>, events: Collection}
     */
    public function month(Item $place, CarbonImmutable $month): array
    {
        $first = $month->startOfMonth();
        $gridStart = $first->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $first->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay()->addDay();
        $events = $this->catalog->events($place, $gridStart->format(self::FORMAT), $gridEnd->format(self::FORMAT));
        $today = self::now()->startOfDay();

        $weeks = [];
        for ($day = $gridStart; $day < $gridEnd; $day = $day->addDay()) {
            $next = $day->addDay();
            $weeks[intdiv((int) $gridStart->diffInDays($day), 7)][] = [
                'date' => $day,
                'inMonth' => $day->month === $first->month,
                'today' => $day->equalTo($today),
                'events' => $events->filter(function (Item $e) use ($day, $next) {
                    $start = self::startOf($e);
                    $end = self::endOf($e) ?? $start;

                    return $start !== null && $start < $next && $end >= $day;
                })->values(),
            ];
        }

        return [
            'month' => $first,
            'previous' => $first->subMonth()->format('Y-m'),
            'next' => $first->addMonth()->format('Y-m'),
            'weeks' => $weeks,
            'events' => $events->filter(fn (Item $e) => ($s = self::startOf($e)) !== null
                && $s < $first->addMonth() && (self::endOf($e) ?? $s) >= $first)->values(),
        ];
    }

    /** The next events, from now on. */
    public function upcoming(Item $place, int $count = 8): Collection
    {
        return $this->catalog->events($place, self::now()->format(self::FORMAT))->take($count)->values();
    }
}
