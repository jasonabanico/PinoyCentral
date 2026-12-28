<?php

namespace App\Site;

use App\Enums\ItemStatus;
use App\Enums\ItemVisibility;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Looks Items up the way PinoyCentral files them (see ContentType). Lookups by id are kept for the
 * request, because a page asks for the same parents many times.
 */
class Catalog
{
    /** @var array<string, ?Item> */
    private array $byId = [];

    public function find(?string $id): ?Item
    {
        if ($id === null || $id === '') {
            return null;
        }
        if (! array_key_exists($id, $this->byId)) {
            $this->byId[$id] = Item::query()->find($id);
        }

        return $this->byId[$id];
    }

    /** @param  iterable<string>  $ids  @return Collection<string, Item> keyed by id */
    public function findMany(iterable $ids): Collection
    {
        $ids = collect($ids)->filter()->unique()->values();
        $missing = $ids->reject(fn ($id) => array_key_exists($id, $this->byId));
        if ($missing->isNotEmpty()) {
            foreach (Item::query()->whereKey($missing->all())->get() as $item) {
                $this->byId[$item->id] = $item;
            }
        }

        return $ids->mapWithKeys(fn ($id) => [$id => $this->byId[$id] ?? null])->filter();
    }

    public function remember(Item $item): Item
    {
        return $this->byId[$item->id] = $item;
    }

    public function forget(string $id): void
    {
        unset($this->byId[$id]);
    }

    /** Items of a type, optionally only those the public may see. */
    public function query(string $type, bool $publicOnly = true): Builder
    {
        return Item::query()
            ->where('content_type', $type)
            ->when($publicOnly, fn (Builder $q) => self::onlyPublic($q));
    }

    public static function onlyPublic(Builder $query): Builder
    {
        return $query->where('status', ItemStatus::Published->value)->where('visibility', ItemVisibility::Public->value);
    }

    public function bySlug(string $type, string $slug, ?string $parentId = null): ?Item
    {
        $item = Item::query()
            ->where('content_type', $type)
            ->where('slug', $slug)
            ->when($parentId !== null, fn (Builder $q) => $q->where('parent_id', $parentId))
            ->first();

        return $item === null ? null : $this->remember($item);
    }

    public function state(string $slug): ?Item
    {
        return $this->bySlug(ContentType::STATE, mb_strtolower($slug));
    }

    public function city(Item $state, string $slug): ?Item
    {
        return $this->bySlug(ContentType::CITY, mb_strtolower($slug), $state->id);
    }

    /** A child of a parent by slug: a city's business, a subject's article, a blog's post. */
    public function child(string $type, Item $parent, string $slug): ?Item
    {
        return $this->bySlug($type, mb_strtolower($slug), $parent->id);
    }

    /** @return Collection<int, Item> */
    public function children(string $type, Item $parent, bool $publicOnly = true): Collection
    {
        return $this->query($type, $publicOnly)->where('parent_id', $parent->id)->get();
    }

    /** @return Collection<int, Item> */
    public function states(bool $publicOnly = true): Collection
    {
        return $this->query(ContentType::STATE, $publicOnly)->orderBy('title')->get();
    }

    /** @return Collection<int, Item> */
    public function cities(?Item $state = null, bool $publicOnly = true): Collection
    {
        return $this->query(ContentType::CITY, $publicOnly)
            ->when($state !== null, fn (Builder $q) => $q->where('parent_id', $state->id))
            ->orderBy('title')
            ->get();
    }

    /** Articles of a subject, in the order their managers set (sort order, then title). */
    public function articles(Item $subject, bool $publicOnly = true): Collection
    {
        return $this->query(ContentType::ARTICLE, $publicOnly)->where('parent_id', $subject->id)
            ->orderBy('sort_order')->orderBy('title')->get();
    }

    public function blogs(Item $subject, bool $publicOnly = true): Collection
    {
        return $this->query(ContentType::BLOG, $publicOnly)->where('parent_id', $subject->id)->orderBy('title')->get();
    }

    /** A blog's posts, newest first. */
    public function posts(Item $blog, bool $publicOnly = true): Collection
    {
        return $this->query(ContentType::BLOG_POST, $publicOnly)->where('parent_id', $blog->id)
            ->orderByDesc('published_at')->orderByDesc('created_at')->get();
    }

    /** The newest posts across every blog. */
    public function latestPosts(int $count): Collection
    {
        return $this->query(ContentType::BLOG_POST)->orderByDesc('published_at')->take($count)->get();
    }

    /** Organisations based in a city, or in any city of a state. */
    public function organisationsIn(Item $place): Collection
    {
        return $this->query(ContentType::ORGANISATION)
            ->where(fn (Builder $q) => $q->where('parent_id', $place->id)->orWhereJsonContains('ancestor_ids', $place->id))
            ->orderBy('title')->get();
    }

    public function profileOf(string|int $userId): ?Item
    {
        return $this->query(ContentType::PROFILE, false)->where('owner_id', (string) $userId)->first();
    }

    /**
     * The events of a city, or of every city in a state, that are on at some time from $from up to (not including) $to, soonest first.
     * Times are "2026-12-24T18:00" strings in the site's time zone, so they compare as text.
     */
    public function events(Item $place, string $from, ?string $to = null, bool $publicOnly = true): Collection
    {
        $starts = "JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.startsAt'))";
        $ends = "COALESCE(JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.endsAt')), {$starts})";

        return $this->query(ContentType::EVENT, $publicOnly)
            ->whereIn('parent_id', $this->cityIdsOf($place))
            ->whereRaw("{$ends} >= ?", [$from])
            ->when($to !== null, fn (Builder $q) => $q->whereRaw("{$starts} < ?", [$to]))
            ->orderByRaw("{$starts} asc")->orderBy('title')
            ->get();
    }

    /** The public events an organisation, business or ambassador hosts, supplies or covers, soonest first. */
    public function eventsWith(Item $item): Collection
    {
        return $this->query(ContentType::EVENT)
            ->where(fn (Builder $q) => $q->where('metadata->organisationId', $item->id)
                ->orWhereJsonContains('metadata->supplierIds', $item->id)
                ->orWhereJsonContains('metadata->ambassadorIds', $item->id))
            ->orderByRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.startsAt')) asc")->orderBy('title')
            ->get();
    }

    /** A place's newest events that are over and have a report or photos to show. */
    public function eventReports(Item $place, string $before, int $count): Collection
    {
        $starts = "JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.startsAt'))";

        return $this->query(ContentType::EVENT)
            ->whereIn('parent_id', $this->cityIdsOf($place))
            ->whereRaw("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.endsAt')), CONCAT(LEFT({$starts}, 10), 'T23:59')) < ?", [$before])
            ->whereRaw("(JSON_EXTRACT(metadata, '$.report') IS NOT NULL OR JSON_LENGTH(metadata, '$.photos') > 0)")
            ->orderByRaw("{$starts} desc")->take($count)->get();
    }

    /** Profiles of community ambassadors (App\Site\Members). */
    public function ambassadors(): Collection
    {
        return $this->query(ContentType::PROFILE)->where('metadata->ambassador', true)->get()
            ->sortBy(fn (Item $p) => mb_strtolower(Members::name($p)))->values();
    }

    /**
     * The partner of each type (PartnerType) to show below a page: one chosen for the page's place
     * (a city, or any city of a state) first, else one chosen for no city in particular. Keyed by type,
     * in PartnerType order; a type with no partner is left out.
     *
     * @return array<string, Item>
     */
    public function featuredPartners(?Item $place = null): array
    {
        $placeCities = $place === null ? [] : $this->cityIdsOf($place);
        $partners = $this->partners();
        $featured = [];
        foreach (array_keys(PartnerType::LABELS) as $type) {
            $ofType = $partners->filter(fn (Item $p) => ($p->metadata['partnerType'] ?? null) === $type);
            $local = $ofType->first(fn (Item $p) => array_intersect($placeCities, (array) ($p->metadata['cityIds'] ?? [])) !== []);
            $anywhere = $ofType->first(fn (Item $p) => ((array) ($p->metadata['cityIds'] ?? [])) === []);
            if (($chosen = $local ?? $anywhere) !== null) {
                $featured[$type] = $chosen;
            }
        }

        return $featured;
    }

    /** A state's blogs and its cities' blogs, or a city's blogs. */
    public function blogsIn(Item $place, bool $publicOnly = true): Collection
    {
        $parents = $place->content_type === ContentType::STATE ? [$place->id, ...$this->cityIdsOf($place)] : [$place->id];

        return $this->query(ContentType::BLOG, $publicOnly)->whereIn('parent_id', $parents)->orderBy('title')->get();
    }

    /** @return string[] The city itself, or every city of a state. */
    public function cityIdsOf(Item $place): array
    {
        return $place->content_type === ContentType::STATE
            ? Item::query()->where('content_type', ContentType::CITY)->where('parent_id', $place->id)->pluck('id')->all()
            : [$place->id];
    }

    /** @return Collection<int, Item> */
    public function partners(bool $publicOnly = true): Collection
    {
        return $this->query(ContentType::PARTNER, $publicOnly)->orderBy('sort_order')->orderBy('title')->get();
    }
}
