<?php

namespace App\Site;

use App\Models\Item;
use Illuminate\Support\Collection;

/** What an event's page needs beyond its date: its program, whether it is over, and who took part. */
class Events
{
    public function __construct(private readonly Catalog $catalog) {}

    /** An event with no end time is over when its day is. */
    public static function isOver(Item $event): bool
    {
        $end = Calendar::endOf($event) ?? Calendar::startOf($event)?->endOfDay();

        return $end !== null && $end < Calendar::now();
    }

    /** Whether it carries the "A Pinoy Central event" mark, which only a site admin gives. */
    public static function isCoBranded(Item $event): bool
    {
        return ($event->metadata['coBranded'] ?? false) === true;
    }

    /**
     * The program, one line each: "10:00 am | Opening parade". A line with no | has no time.
     *
     * @return array<int, array{time:string, what:string}>
     */
    public static function program(Item $event): array
    {
        $rows = [];
        foreach (preg_split('/\R/', (string) ($event->metadata['program'] ?? '')) ?: [] as $line) {
            [$time, $what] = str_contains($line, '|') ? explode('|', $line, 2) : ['', $line];
            if (trim($what) !== '') {
                $rows[] = ['time' => trim($time), 'what' => trim($what)];
            }
        }

        return $rows;
    }

    /**
     * The events an organisation or business hosts or supplies, or an ambassador covers: those coming up,
     * soonest first, and those over, newest first.
     *
     * @return array{coming: Collection, past: Collection}
     */
    public function of(Item $item): array
    {
        [$past, $coming] = $this->catalog->eventsWith($item)->partition(fn (Item $e) => self::isOver($e));

        return ['coming' => $coming->values(), 'past' => $past->reverse()->values()];
    }
}
