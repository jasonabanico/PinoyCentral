<?php

namespace App\Site;

/**
 * The channels of a city page, each at its own address under /cities/{state}/{city}. The Marketplace
 * (the business directory) is the city's own page. The other slugs are kept from city articles, which
 * share the addresses below a city.
 */
final class CityChannel
{
    public const MARKETPLACE = '';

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

    /** Slugs a city article may not take. */
    public const RESERVED = [self::BLOGS, self::COMMUNITIES, self::EVENTS, self::PARTNERS, 'events', 'market', 'marketplace'];
}
