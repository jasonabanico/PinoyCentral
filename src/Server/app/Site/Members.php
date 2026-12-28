<?php

namespace App\Site;

use App\Models\Item;

/**
 * How a member is named in public. A member is their username, so their real name stays private. A community
 * ambassador speaks for Pinoy Central, so they have a display name too. Only a site admin makes someone an
 * ambassador and sets that name (metadata.ambassador, metadata.displayName): nobody can pose as someone else.
 */
final class Members
{
    public static function isAmbassador(?Item $profile): bool
    {
        return ($profile?->metadata['ambassador'] ?? false) === true;
    }

    public static function name(Item $profile): string
    {
        $name = $profile->metadata['displayName'] ?? null;

        return self::isAmbassador($profile) && filled($name) ? $name : (string) $profile->slug;
    }
}
