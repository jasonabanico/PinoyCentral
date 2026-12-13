<?php

namespace App\Site;

/**
 * The channels of a state or city page. The place's own page is an overview that features every
 * channel equally; each channel has its own address below it:
 *
 *   /states/vic/marketplace          /cities/vic/melbourne/marketplace
 *   /states/vic/blogs                /cities/vic/melbourne/blogs
 *   ...
 *
 * A place's articles share those addresses, so they cannot take these slugs.
 */
final class PlaceChannel
{
    public const OVERVIEW = '';

    public const MARKETPLACE = 'marketplace';

    public const BLOGS = 'blogs';

    public const COMMUNITIES = 'communities';

    public const EVENTS = 'whats-happening';

    public const PARTNERS = 'partners';

    /** In the order they show. */
    public const LABELS = [
        self::MARKETPLACE => 'Marketplace',
        self::BLOGS => 'Blogs',
        self::COMMUNITIES => 'Communities',
        self::EVENTS => "What's Happening",
        self::PARTNERS => 'Partners',
    ];

    public const ICONS = [
        self::MARKETPLACE => '🛍️',
        self::BLOGS => '✍️',
        self::COMMUNITIES => '🤝',
        self::EVENTS => '🎉',
        self::PARTNERS => '⭐',
    ];

    /** Slugs a state or city article may not take. */
    public const RESERVED = [self::MARKETPLACE, self::BLOGS, self::COMMUNITIES, self::EVENTS, self::PARTNERS, 'events', 'market'];
}
