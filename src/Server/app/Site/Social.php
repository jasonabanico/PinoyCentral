<?php

namespace App\Site;

use App\Models\Item;
use Illuminate\Http\Request;

/** Links to someone's social pages: metadata.social = {facebook, instagram, tiktok, youtube}. */
final class Social
{
    /** Network => [label, the sites its addresses may be on]. */
    public const NETWORKS = [
        'facebook' => ['Facebook', ['facebook.com', 'fb.com', 'fb.me']],
        'instagram' => ['Instagram', ['instagram.com']],
        'tiktok' => ['TikTok', ['tiktok.com']],
        'youtube' => ['YouTube', ['youtube.com', 'youtu.be']],
    ];

    public const TYPES = [ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::PROFILE];

    public static function rules(): array
    {
        $rules = [];
        foreach (self::NETWORKS as $network => [$label, $hosts]) {
            $rules["social_{$network}"] = ['nullable', 'url:https', 'max:255', function ($attribute, $value, $fail) use ($label, $hosts) {
                if (! self::isOn($value, $hosts)) {
                    $fail("That is not a {$label} address.");
                }
            }];
        }

        return $rules;
    }

    public static function fromForm(Request $request): ?array
    {
        $links = [];
        foreach (array_keys(self::NETWORKS) as $network) {
            if (filled($url = $request->input("social_{$network}"))) {
                $links[$network] = $url;
            }
        }

        return $links === [] ? null : $links;
    }

    /** @return array<string, string> Label => address. */
    public static function links(Item $item): array
    {
        $links = [];
        foreach (self::NETWORKS as $network => [$label, $hosts]) {
            $url = $item->metadata['social'][$network] ?? null;
            if (is_string($url) && self::isOn($url, $hosts)) {
                $links[$label] = $url;
            }
        }

        return $links;
    }

    private static function isOn(mixed $url, array $hosts): bool
    {
        if (! is_string($url) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            return false;
        }
        $host = mb_strtolower((string) parse_url($url, PHP_URL_HOST));

        return collect($hosts)->contains(fn ($h) => $host === $h || str_ends_with($host, ".{$h}"));
    }
}
