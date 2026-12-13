<?php

namespace Database\Seeders;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use App\Site\Calendar;
use App\Site\ContentType;
use App\Site\Editor;
use Illuminate\Database\Seeder;

/**
 * One sample for each of Melbourne's channels, so a fresh site does not look empty: a Marketplace
 * listing, a blog with a post, a community organisation, an event and a partner. The names are made
 * up; the details follow what Filipino life in Melbourne looks like (the west: Tarneit, Werribee,
 * St Albans; bakeshops, seniors' groups, Christmas parol nights). Edit or delete them in /account.
 *
 *   php artisan db:seed --class=SampleContentSeeder
 *
 * Running it again adds nothing that is already there.
 */
class SampleContentSeeder extends Seeder
{
    public function run(Editor $editor): void
    {
        $owner = User::query()->where('is_admin', true)->orderBy('id')->first();
        if ($owner === null) {
            $this->command?->error('Make a site admin first (php artisan pinoy:admin you@example.com).');

            return;
        }
        $state = Item::query()->where('content_type', ContentType::STATE)->where('slug', 'vic')->first();
        $city = $state === null ? null : Item::query()->where('content_type', ContentType::CITY)->where('slug', 'melbourne')->where('parent_id', $state->id)->first();
        if ($city === null) {
            $this->command?->error('Run the PlacesSeeder first: there is no Melbourne.');

            return;
        }

        $make = function (string $type, array $values, ?string $parentId) use ($editor, $owner) {
            $existing = Item::query()->where('content_type', $type)->where('slug', $values['slug'])
                ->when(Editor::slugScopedToParent($type), fn ($q) => $q->where('parent_id', $parentId))->first();

            return $existing ?? $editor->create($type, $values + ['parent_id' => $parentId, 'status' => ItemStatus::Published], $owner);
        };

        $organisation = $make(ContentType::ORGANISATION, [
            'title' => 'Bayanihan Seniors of Wyndham',
            'slug' => 'bayanihan-seniors-of-wyndham',
            'summary' => 'A social club for Filipino seniors in Werribee, Hoppers Crossing and Tarneit.',
            'content' => "We are Filipino lolos and lolas who meet every Wednesday to share merienda, sing, dance and look out for one another.\n\n"
                ."**What we do**\n\n- Weekly social mornings with bingo, line dancing and karaoke\n- Help with Centrelink, My Aged Care and medical appointments, in Tagalog, Ilocano or Bisaya\n"
                ."- Trips, a Christmas party and our Philippine Independence Day programme in June\n\n"
                .'New members are always welcome, and so are their families. Just come along.',
            'metadata' => ['approved' => true, 'address' => 'Wyndham Park Community Centre, Werribee VIC', 'contactEmail' => 'hello@example.com'],
            'tags' => ['seniors', 'Tagalog', 'Ilocano', 'Bisaya'],
        ], $city->id);

        $make(ContentType::BUSINESS, [
            'title' => "Lola Nena's Bakeshop",
            'slug' => 'lola-nenas-bakeshop',
            'summary' => 'Pandesal from 6am, ube cheese pandesal, ensaymada and Christmas bibingka.',
            'content' => "A family bakeshop in Tarneit baking the breads you grew up with.\n\n"
                .'Pandesal comes out of the oven from 6am every day. Our ube cheese pandesal sells out by mid-morning on weekends, so come early or pre-order. '
                ."We also bake ensaymada, spanish bread, monay and pan de coco, and take orders for birthday cakes and bilao trays of pancit and kakanin.\n\n"
                .'From December we bake bibingka and puto bumbong for Simbang Gabi.',
            'metadata' => [
                'approved' => true,
                'categories' => ['bakeries-and-pastry-shops', 'catering'],
                'address' => 'Tarneit VIC 3029',
                'contactEmail' => 'orders@example.com',
                'organisationIds' => [$organisation->id],
            ],
            'tags' => ['pandesal', 'ube', 'ensaymada', 'bibingka', 'pre-orders'],
        ], $city->id);

        $blog = $make(ContentType::BLOG, [
            'title' => 'Kain Tayo Melbourne',
            'slug' => 'kain-tayo-melbourne',
            'summary' => 'Eating our way around Filipino Melbourne.',
            'content' => 'Notes on where to find the food of home in Melbourne, from the carinderias of the west to the new Filipino restaurants in the city.',
        ], $city->id);

        $make(ContentType::BLOG_POST, [
            'title' => "A Filipino food trip through Melbourne's west",
            'slug' => 'filipino-food-trip-melbournes-west',
            'summary' => 'Pandesal in Tarneit, lechon in St Albans and halo-halo to finish: a Saturday well spent.',
            'content' => "If you want Filipino food in Melbourne, head west. Tarneit, Werribee, Point Cook and St Albans are where many of us live, so that is where the bakeshops, carinderias and Asian grocers are.\n\n"
                ."## Morning: pandesal and kape\n\nStart early at a Tarneit bakeshop for warm pandesal, then take a bag of ube cheese pandesal for later. If it is December, look out for bibingka.\n\n"
                ."## Lunch: lechon and turo-turo\n\nSt Albans and Sunshine have turo-turo counters where you point at what you want: adobo, kare-kare, dinuguan, pancit. On weekends some sell lechon by the kilo, skin and all.\n\n"
                ."## Shopping: the Filipino aisle\n\nThe Asian grocers in the west stock calamansi, Datu Puti, Lucky Me, frozen longganisa and tocino, and dried fish. Even the big supermarkets now carry a few Filipino brands.\n\n"
                ."## To finish: halo-halo\n\nEnd the day with halo-halo: shaved ice, leche flan, ube halaya and sweet beans. Best on a hot Melbourne afternoon.\n\n"
                .'Know a place we should try? Tell us in the Marketplace, or list your own business there.',
            'tags' => ['food', 'Tarneit', 'St Albans', 'halo-halo'],
        ], $blog->id);

        $year = Calendar::now()->month === 12 && Calendar::now()->day > 19 ? Calendar::now()->year + 1 : Calendar::now()->year;
        $make(ContentType::EVENT, [
            'title' => 'Pasko sa Werribee: Parol Night',
            'slug' => 'pasko-sa-werribee-parol-night',
            'summary' => 'Make a parol, sing carols and share noche buena food with the community.',
            'content' => "Celebrate a Filipino Christmas in Melbourne's west.\n\n"
                ."- **Parol making** for kids and grown-ups, with all materials provided\n- **Carols** from community choirs, and a parol lantern walk at dusk\n"
                ."- **Food stalls** with bibingka, puto bumbong, lechon and hot tsokolate\n\nBring a picnic rug and the whole family. Free entry.",
            'metadata' => [
                'approved' => true,
                'startsAt' => "{$year}-12-19T16:00",
                'endsAt' => "{$year}-12-19T21:00",
                'venue' => 'Wyndham Park',
                'address' => 'Werribee VIC 3030',
                'price' => 'Free',
                'organisationId' => $organisation->id,
            ],
        ], $city->id);

        $make(ContentType::PARTNER, [
            'title' => 'Kababayan Remit',
            'slug' => 'kababayan-remit',
            'summary' => 'Send money home to the Philippines with low, flat fees.',
            'content' => "## Padala, made simple\n\nKababayan Remit helps Filipinos in Australia send money to family in the Philippines: to any bank, GCash, Maya or a pera padala outlet for cash pick-up.\n\n"
                ."- A flat fee on every transfer, with the exchange rate shown up front\n- Most transfers arrive the same day\n- Help in English, Tagalog and Bisaya\n\n"
                .'Kababayan Remit is a proud partner of PinoyCentral and the Filipino community in Melbourne.',
            'metadata' => ['website' => 'https://example.com', 'cityIds' => [$city->id]],
        ], null);

        $this->command?->info('Sample content is in Melbourne: a listing, a blog and post, a community, an event and a partner.');
    }
}
