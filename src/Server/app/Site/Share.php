<?php

namespace App\Site;

use App\Models\Item;
use Illuminate\Support\Str;

/** What Facebook and other apps show when a page is shared (the Open Graph tags in layouts/site). */
class Share
{
    public const DEFAULT_IMAGE = '/img/pinoycentral-og.jpg';

    public function __construct(private readonly Urls $urls) {}

    /**
     * @param  ?Item  $item  What the page is about; null for a list or a form.
     * @param  ?Item  $pictureOf  Whose photo to use when the page is not about one Item (a city's channels).
     * @return array{description:string, url:string, image:string, size:?array{0:int,1:int}, type:string}
     */
    public function tags(?Item $item, ?string $description, ?Item $pictureOf = null): array
    {
        $image = self::imageOf($item ?? $pictureOf);

        return [
            'description' => self::describe($item, $description),
            'url' => url($this->urls->for($item) ?? request()->path()),
            'image' => str_starts_with($image, '/') ? url($image) : $image,
            'size' => Photos::size($image),
            'type' => in_array($item?->content_type, [ContentType::ARTICLE, ContentType::BLOG_POST], true) ? 'article' : 'website',
        ];
    }

    /** The cover, else the first gallery photo, else the logo, else Pinoy Central's own picture. */
    public static function imageOf(?Item $item): string
    {
        $m = $item?->metadata ?? [];

        return $m['imageUrl'] ?? Photos::gallery($m)[0]['url'] ?? $m['logoUrl'] ?? self::DEFAULT_IMAGE;
    }

    private static function describe(?Item $item, ?string $description): string
    {
        if (filled($description)) {
            return $description;
        }
        $text = html_entity_decode(strip_tags(Markdown::toHtml($item?->content)), ENT_QUOTES | ENT_HTML5);

        return Str::limit(Str::squish($text), 200) ?: "The Filipino community's events, stories, businesses and communities in one place.";
    }
}
