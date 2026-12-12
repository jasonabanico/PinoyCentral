<?php

namespace App\Site;

use App\Models\Item;
use App\Search\SearchDocument;
use App\Search\SearchIndex;
use App\Search\SearchRequest;
use App\Search\SearchSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The Market: businesses listed in a state or city, by category and free text. Text goes through
 * RegalCms Search (relevance over name, summary, description and tags); without text the listings
 * come straight from Items. Either way only public listings in public places are returned, featured
 * ones first, then A to Z.
 */
class Market
{
    /** The most listings a text search reads from the index. */
    public const SEARCH_LIMIT = 100;

    public function __construct(
        private readonly Catalog $catalog,
        private readonly Access $access,
        private readonly SearchIndex $index,
    ) {}

    /**
     * @return array{businesses: Collection<int, Item>, categoryCounts: array<string,int>, cityCounts: array<string,int>, total: int}
     *                                                                                                                                categoryCounts and cityCounts count every listing in the area, ignoring the text and category.
     */
    public function browse(?Item $area = null, ?string $text = null, ?string $category = null): array
    {
        $all = $this->inArea($area);

        $categoryCounts = [];
        $cityCounts = [];
        foreach ($all as $business) {
            foreach (self::categoriesOf($business) as $slug) {
                $categoryCounts[$slug] = ($categoryCounts[$slug] ?? 0) + 1;
            }
            $cityCounts[$business->parent_id] = ($cityCounts[$business->parent_id] ?? 0) + 1;
        }
        arsort($categoryCounts);

        $text = self::cleanText($text);
        $matches = $all;
        if ($category !== null && $category !== '') {
            $matches = $matches->filter(fn (Item $b) => in_array($category, self::categoriesOf($b), true));
        }
        if ($text !== null) {
            $ids = $this->searchIds($text, $area, $category);
            $matches = $matches->filter(fn (Item $b) => in_array($b->id, $ids, true));
        }

        return [
            'businesses' => self::sort($matches)->values(),
            'categoryCounts' => $categoryCounts,
            'cityCounts' => $cityCounts,
            'total' => $all->count(),
        ];
    }

    /** Featured listings for the front page, then the newest. */
    public function featured(int $count): Collection
    {
        return self::sort($this->inArea(null))
            ->sortByDesc(fn (Item $b) => [self::isFeatured($b) ? 1 : 0, $b->published_at?->getTimestamp() ?? 0])
            ->take($count)->values();
    }

    /** @return string[] */
    public static function categoriesOf(Item $business): array
    {
        return array_values(array_filter((array) ($business->metadata['categories'] ?? []), 'is_string'));
    }

    public static function isFeatured(Item $business): bool
    {
        $until = $business->metadata['featuredUntil'] ?? null;

        return is_string($until) && $until !== '' && strtotime($until) > time();
    }

    /** Public listings whose city (and state) are public, in a state, a city or everywhere. */
    private function inArea(?Item $area): Collection
    {
        $businesses = $this->catalog->query(ContentType::BUSINESS)
            ->when($area !== null, fn (Builder $q) => $q->whereJsonContains('ancestor_ids', $area->id))
            ->get();
        $this->catalog->findMany($businesses->pluck('parent_id'));

        return $businesses->filter(fn (Item $b) => $this->access->canView(null, $b));
    }

    /** @return string[] item ids, best match first */
    private function searchIds(string $text, ?Item $area, ?string $category): array
    {
        $terms = [];
        if ($area !== null) {
            $terms[] = ['attribute' => $area->content_type === ContentType::STATE ? 'state' : 'city', 'anyOf' => [$area->id]];
        }
        if ($category !== null && $category !== '') {
            $terms[] = ['attribute' => 'category', 'anyOf' => [$category]];
        }

        return $this->index->search(new SearchRequest(
            siteKey: config('search.site_key'),
            text: $text,
            contentTypes: [ContentType::BUSINESS],
            terms: $terms,
            sort: SearchSort::Relevance,
            take: self::SEARCH_LIMIT,
        ))->items->map(fn (SearchDocument $d) => $d->item_id)->all();
    }

    private static function sort(Collection $businesses): Collection
    {
        return $businesses->sortBy([
            fn (Item $a, Item $b) => (self::isFeatured($b) <=> self::isFeatured($a)),
            fn (Item $a, Item $b) => strcasecmp($a->title, $b->title),
        ]);
    }

    private static function cleanText(?string $text): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : mb_substr($text, 0, 100);
    }
}
