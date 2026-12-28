<?php

namespace App\Site;

/**
 * The Item content types PinoyCentral uses, and how each one is filed on the RegalCms Item.
 *
 *   state         slug "vic", metadata.code "VIC". The top of the place hierarchy.
 *   city          parent_id = its state. Slug unique within the state.
 *   business      A Market listing. parent_id = its city; ancestor_ids = [state, city]. Slug unique within the city.
 *                 metadata: categories[], contactEmail, contactPhone, website, address, logoUrl, organisationIds[], featuredUntil.
 *   organisation  parent_id = the city it is based in (optional). Slug unique site-wide.
 *   profile       A member's public profile. owner_id = the user's id, slug = their username.
 *                 metadata: imageUrl, social, and for a community ambassador ambassador, displayName (see Members).
 *   article       parent_id = what it belongs to (a profile, state, city, business, organisation or event). Slug unique within it.
 *   blog          parent_id = what it is about (same subjects as an article). Slug unique site-wide.
 *   blog-post     parent_id = its blog. Slug unique within the blog.
 *   event         On a city's What's Happening calendar. parent_id = its city. Slug unique within the city.
 *                 metadata: startsAt, endsAt ("2026-12-24T18:00", in config site.timezone), venue, address,
 *                 website, price, imageUrl, organisationId (the host: an organisation or a business), supplierIds[]
 *                 (businesses), ambassadorIds[] (profiles covering it), program, report (after it), coBranded.
 *   partner       A partner with its own landing page. No parent. Slug unique site-wide.
 *                 metadata: partnerType (see PartnerType), logoUrl, website, cityIds[] (the cities where it is the
 *                 partner shown below every page; none = everywhere).
 *
 * The public site only shows an Item that is Published and Public. Everything else is a draft
 * that its managers see.
 */
final class ContentType
{
    public const STATE = 'state';

    public const CITY = 'city';

    public const BUSINESS = 'business';

    public const ORGANISATION = 'organisation';

    public const PROFILE = 'profile';

    public const ARTICLE = 'article';

    public const BLOG = 'blog';

    public const BLOG_POST = 'blog-post';

    public const EVENT = 'event';

    public const PARTNER = 'partner';

    /** What an article or blog can belong to (an event has articles only). */
    public const SUBJECTS = [self::PROFILE, self::STATE, self::CITY, self::BUSINESS, self::ORGANISATION, self::EVENT];

    public const LABELS = [
        self::STATE => 'State',
        self::CITY => 'City',
        self::BUSINESS => 'Market listing',
        self::ORGANISATION => 'Organisation',
        self::PROFILE => 'Member',
        self::ARTICLE => 'Article',
        self::BLOG => 'Blog',
        self::BLOG_POST => 'Blog post',
        self::EVENT => 'Event',
        self::PARTNER => 'Partner',
    ];

    public static function label(string $type): string
    {
        return self::LABELS[$type] ?? ucfirst($type);
    }
}
