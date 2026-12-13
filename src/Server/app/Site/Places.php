<?php

namespace App\Site;

use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * LocalHubs' geography navigator: where a visitor goes when there is only one way down. With one
 * state the home page leads to it, and a state with one city leads to the city, in a single hop.
 * Only places the visitor may see count, so a draft city does not trap anyone.
 */
class Places
{
    public function __construct(private readonly Catalog $catalog, private readonly Access $access, private readonly Urls $urls) {}

    public static function enabled(): bool
    {
        return (bool) config('site.collapse_single_places', true);
    }

    /** Where the home page (or the list of states) should go, or null to show it. */
    public function collapseHome(?User $viewer): ?string
    {
        if (! self::enabled()) {
            return null;
        }
        $states = $this->visible($viewer, $this->catalog->states(publicOnly: false));
        if ($states->count() !== 1) {
            return null;
        }

        return $this->collapseStateCore($viewer, $states->first()) ?? $this->urls->for($states->first());
    }

    /** Where a state's page should go, or null to show it. */
    public function collapseState(?User $viewer, Item $state): ?string
    {
        return self::enabled() ? $this->collapseStateCore($viewer, $state) : null;
    }

    private function collapseStateCore(?User $viewer, Item $state): ?string
    {
        $cities = $this->visible($viewer, $this->catalog->cities($state, publicOnly: false));

        return $cities->count() === 1 ? $this->urls->for($cities->first()) : null;
    }

    private function visible(?User $viewer, Collection $places): Collection
    {
        return $places->filter(fn (Item $p) => ! blank($p->slug) && $this->access->canView($viewer, $p))->values();
    }
}
