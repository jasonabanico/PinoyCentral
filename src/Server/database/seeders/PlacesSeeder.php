<?php

namespace Database\Seeders;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use App\Site\ContentType;
use App\Site\Editor;
use Illuminate\Database\Seeder;

/**
 * The places PinoyCentral starts with: Victoria, and Melbourne in it. Running it again changes
 * nothing; more states and cities are added by a site admin in /account.
 */
class PlacesSeeder extends Seeder
{
    public const PLACES = [
        [
            'title' => 'Victoria', 'slug' => 'vic', 'code' => 'VIC',
            'summary' => 'Filipino businesses, organisations and stories across Victoria.',
            'cities' => [
                ['title' => 'Melbourne', 'slug' => 'melbourne', 'summary' => 'The Filipino community of greater Melbourne.'],
            ],
        ],
    ];

    public function run(Editor $editor): void
    {
        $owner = User::query()->where('is_admin', true)->orderBy('id')->first()
            ?? User::query()->firstOrCreate(['email' => 'system@pinoycentral.local'], ['name' => 'Pinoy Central', 'password' => bin2hex(random_bytes(24))]);

        foreach (self::PLACES as $place) {
            $state = Item::query()->where('content_type', ContentType::STATE)->where('slug', $place['slug'])->first()
                ?? $editor->create(ContentType::STATE, [
                    'title' => $place['title'], 'slug' => $place['slug'], 'summary' => $place['summary'],
                    'status' => ItemStatus::Published, 'metadata' => ['code' => $place['code']],
                ], $owner);

            foreach ($place['cities'] as $city) {
                $exists = Item::query()->where('content_type', ContentType::CITY)->where('parent_id', $state->id)->where('slug', $city['slug'])->exists();
                if (! $exists) {
                    $editor->create(ContentType::CITY, [
                        'title' => $city['title'], 'slug' => $city['slug'], 'summary' => $city['summary'],
                        'parent_id' => $state->id, 'status' => ItemStatus::Published,
                    ], $owner);
                }
            }
        }
    }
}
