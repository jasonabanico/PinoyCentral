<?php

namespace App\Site;

use App\Models\Item;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Counts visits without cookies and without keeping anything about a person. page_stats holds totals per day:
 *
 *   view      a page was opened. path, item_id (what the page is about), source (where the visitor came from)
 *   visitor   someone's first page of the day, with its source
 *   click     someone followed a listing's, event's or partner's website link (/out/{id})
 *
 * To know a visitor from a second page view, a scrambled code made from the day, address and browser is kept
 * in stat_visitors until the next day's first visitors arrive, then deleted. Robots, site admins and the
 * member area are not counted.
 */
class Stats
{
    public const SOURCES = [
        'facebook' => 'Facebook', 'instagram' => 'Instagram', 'search' => 'Search engines', 'other' => 'Other websites',
        'direct' => 'Direct, or not known', 'internal' => 'Within Pinoy Central',
    ];

    private const ROBOTS = '/bot|crawl|spider|slurp|facebookexternalhit|facebookcatalog|preview|scan|monitor|curl|wget|python|java\/|okhttp|go-http|headless|lighthouse|axios|node-fetch/i';

    public static function counts(Request $request): bool
    {
        $agent = (string) $request->userAgent();
        $purpose = $request->header('Sec-Purpose', '').$request->header('Purpose', '').$request->header('X-Moz', '');
        /** @var ?User $user */
        $user = $request->user();

        return $agent !== '' && preg_match(self::ROBOTS, $agent) !== 1 && ! str_contains($purpose, 'prefetch') && $user?->is_admin !== true;
    }

    public function view(Request $request, ?string $itemId): void
    {
        $day = self::today()->toDateString();
        $source = self::sourceOf($request);
        $this->add($day, 'view', '/'.ltrim($request->path(), '/'), $source, $itemId);

        $code = hash_hmac('sha256', "{$day}|{$request->ip()}|{$request->userAgent()}", (string) config('app.key'));
        if (DB::table('stat_visitors')->insertOrIgnore(['day' => $day, 'code' => $code]) === 1) {
            $this->add($day, 'visitor', '', $source, null);
            DB::table('stat_visitors')->where('day', '<', $day)->delete();
        }
    }

    public function click(Item $item, string $path): void
    {
        $this->add(self::today()->toDateString(), 'click', $path, '', $item->id);
    }

    public static function sourceOf(Request $request): string
    {
        $host = mb_strtolower((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST));
        $is = fn (string ...$domains) => collect($domains)->contains(fn ($d) => $host === $d || str_ends_with($host, ".{$d}"));

        return match (true) {
            $host !== '' && $host === mb_strtolower($request->getHost()) => 'internal',
            $is('facebook.com', 'fb.com', 'fb.me', 'messenger.com') || $request->query->has('fbclid') => 'facebook',
            $is('instagram.com') => 'instagram',
            preg_match('/(^|\.)(google|bing|duckduckgo|yahoo|ecosia)\./', $host) === 1 => 'search',
            $host !== '' => 'other',
            default => 'direct',
        };
    }

    /** Totals since a day. @return array{visitor:int, view:int, click:int} */
    public function totals(int $days, ?string $itemId = null): array
    {
        $rows = $this->since($days)->when($itemId !== null, fn ($q) => $q->where('item_id', $itemId))
            ->groupBy('kind')->selectRaw('kind, SUM(count) AS total')->pluck('total', 'kind');

        return ['visitor' => (int) $rows->get('visitor'), 'view' => (int) $rows->get('view'), 'click' => (int) $rows->get('click')];
    }

    /** The most opened pages, or most followed links. @return Collection<int, object{path:string, item_id:?string, total:int}> */
    public function top(string $kind, int $days, int $count = 15): Collection
    {
        return $this->since($days)->where('kind', $kind)->groupBy('path')
            ->selectRaw('path, MAX(item_id) AS item_id, SUM(count) AS total')->orderByDesc('total')->orderBy('path')->limit($count)->get();
    }

    /** Where visitors arrived from, most first. @return Collection<string, int> */
    public function sources(int $days): Collection
    {
        return $this->since($days)->where('kind', 'visitor')->groupBy('source')
            ->selectRaw('source, SUM(count) AS total')->orderByDesc('total')->pluck('total', 'source')->map(fn ($n) => (int) $n);
    }

    /** Each day with visits, newest first. @return Collection<string, array<string, int>> */
    public function daily(int $days): Collection
    {
        return $this->since($days)->groupBy('day', 'kind')->selectRaw('day, kind, SUM(count) AS total')->orderByDesc('day')->get()
            ->groupBy('day')->map(fn ($rows) => $rows->mapWithKeys(fn ($r) => [$r->kind => (int) $r->total])->all());
    }

    private function since(int $days)
    {
        return DB::table('page_stats')->where('day', '>', self::today()->subDays($days)->toDateString());
    }

    private function add(string $day, string $kind, string $path, string $source, ?string $itemId): void
    {
        DB::table('page_stats')->upsert(
            [['day' => $day, 'kind' => $kind, 'path' => mb_substr($path, 0, 255), 'source' => $source, 'item_id' => $itemId, 'count' => 1]],
            ['day', 'kind', 'path', 'source'],
            ['count' => DB::raw('page_stats.count + 1')],
        );
    }

    private static function today(): CarbonImmutable
    {
        return Calendar::now()->startOfDay();
    }
}
