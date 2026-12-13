<?php

namespace App\Site;

use Illuminate\Support\Str;

/** Renders member-written Markdown. Raw HTML is stripped and unsafe links dropped. */
final class Markdown
{
    public static function toHtml(?string $text): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        return Str::markdown($text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
    }

    /** The first paragraph, and the rest, for "Read more". @return array{0:string,1:string} */
    public static function split(?string $text): array
    {
        $html = self::toHtml($text);
        $end = strpos($html, '</p>');
        if (! str_starts_with(ltrim($html), '<p') || $end === false) {
            return [$html, ''];
        }

        return [substr($html, 0, $end + 4), trim(substr($html, $end + 4))];
    }
}
