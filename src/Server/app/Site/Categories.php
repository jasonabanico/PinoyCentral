<?php

namespace App\Site;

/**
 * The Market's categories, from resources/data/market-categories.json (LocalHubs' business
 * categories). A listing names up to five of them by slug in metadata.categories.
 */
final class Categories
{
    public const MAX_PER_LISTING = 5;

    /** @var array<string, array{slug:string,name:string,group:string,icon:string,hidden:bool}>|null */
    private static ?array $bySlug = null;

    /** @return array<string, array{slug:string,name:string,group:string,icon:string,hidden:bool}> */
    public static function all(): array
    {
        if (self::$bySlug === null) {
            $rows = json_decode((string) file_get_contents(resource_path('data/market-categories.json')), true) ?? [];
            self::$bySlug = [];
            foreach ($rows as $row) {
                self::$bySlug[$row['slug']] = $row;
            }
        }

        return self::$bySlug;
    }

    /** Categories a listing may choose, grouped for a select box. @return array<string, array<int, array>> */
    public static function grouped(): array
    {
        $groups = [];
        foreach (self::all() as $category) {
            if (! $category['hidden']) {
                $groups[$category['group']][] = $category;
            }
        }
        ksort($groups);

        return $groups;
    }

    public static function find(?string $slug): ?array
    {
        return $slug === null ? null : (self::all()[$slug] ?? null);
    }

    /** The known categories among the given slugs, in the given order. */
    public static function forSlugs(array $slugs): array
    {
        return array_values(array_filter(array_map(fn ($s) => self::find((string) $s), $slugs)));
    }
}
