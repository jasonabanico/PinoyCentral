<?php

namespace App\Site;

use App\Models\Item;

/**
 * The one place public addresses are built:
 *
 *   /states/vic                                  /states/vic/{article}
 *   /cities/vic/melbourne                        /cities/vic/melbourne/{article}
 *   /market/vic/melbourne/{business}             /market/vic/melbourne/{business}/{article}
 *   /organisations/{organisation}                /organisations/{organisation}/{article}
 *   /users/{username}                            /users/{username}/{article}
 *   /blogs/{blog}                                /blogs/{blog}/{post}
 *   /states/vic/{channel}                        /cities/vic/melbourne/{channel}     (see PlaceChannel)
 *   /cities/vic/melbourne/whats-happening/{event}      and /{article}
 *   /partners/{partner}
 *
 * Null when an Item, or one it hangs from, has no slug.
 */
class Urls
{
    public function __construct(private readonly Catalog $catalog) {}

    public function for(?Item $item): ?string
    {
        if ($item === null || blank($item->slug)) {
            return null;
        }

        return match ($item->content_type) {
            ContentType::STATE => "/states/{$item->slug}",
            ContentType::CITY => $this->under($item, ContentType::STATE, fn ($state) => "/cities/{$state->slug}/{$item->slug}"),
            ContentType::BUSINESS => $this->businessUrl($item),
            ContentType::ORGANISATION => "/organisations/{$item->slug}",
            ContentType::PROFILE => "/users/{$item->slug}",
            ContentType::BLOG => "/blogs/{$item->slug}",
            ContentType::PARTNER => "/partners/{$item->slug}",
            ContentType::EVENT => $this->under($item, ContentType::CITY, fn ($city) => ($events = $this->channel($city, PlaceChannel::EVENTS))
                === null ? null : "{$events}/{$item->slug}"),
            ContentType::ARTICLE, ContentType::BLOG_POST => ($base = $this->for($this->catalog->find($item->parent_id))) === null
                ? null : "{$base}/{$item->slug}",
            default => null,
        };
    }

    /** The Market page of a state or city. */
    public function market(?Item $state = null, ?Item $city = null, array $query = []): string
    {
        $path = '/market';
        if ($state !== null) {
            $path .= "/{$state->slug}";
            if ($city !== null) {
                $path .= "/{$city->slug}";
            }
        }
        $query = array_filter($query, fn ($v) => $v !== null && $v !== '');

        return $query === [] ? $path : $path.'?'.http_build_query($query);
    }

    /** A channel of a state or city: /cities/vic/melbourne/communities. The overview is the place's own page. */
    public function channel(Item $place, string $channel, array $query = []): ?string
    {
        $base = $this->for($place);
        if ($base === null) {
            return null;
        }
        $path = $channel === PlaceChannel::OVERVIEW ? $base : "{$base}/{$channel}";
        $query = array_filter($query, fn ($v) => $v !== null && $v !== '');

        return $query === [] ? $path : $path.'?'.http_build_query($query);
    }

    private function businessUrl(Item $business): ?string
    {
        $city = $this->catalog->find($business->parent_id);
        $state = $city === null ? null : $this->catalog->find($city->parent_id);
        if ($city === null || $state === null || blank($city->slug) || blank($state->slug)) {
            return null;
        }

        return "/market/{$state->slug}/{$city->slug}/{$business->slug}";
    }

    private function under(Item $item, string $parentType, callable $build): ?string
    {
        $parent = $this->catalog->find($item->parent_id);

        return $parent !== null && $parent->content_type === $parentType && ! blank($parent->slug) ? $build($parent) : null;
    }
}
