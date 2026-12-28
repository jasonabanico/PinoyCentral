<?php

namespace Database\Seeders;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use App\Site\Calendar;
use App\Site\Categories;
use App\Site\ContentType;
use App\Site\Editor;
use Illuminate\Database\Seeder;

/**
 * One sample for each of Melbourne's channels, so a fresh site does not look empty: a Marketplace
 * listing, a blog with a post, a community organisation and an event, plus a partner of each kind for
 * the strip below every page. The names are made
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
                'featuredUntil' => Calendar::now()->addYear()->format('Y-m-d'), // featured, so it leads the Marketplace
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

        // A few more of each, so every channel has a full row of cards to show.
        $moreOrganisations = [
            ['Filipino Nurses of Victoria', 'filipino-nurses-of-victoria', 'Support, CPD nights and mentoring for Filipino nurses and carers.', ['nurses', 'carers', 'mentoring']],
            ['Simbahang Pilipino Point Cook', 'simbahang-pilipino-point-cook', 'A Filipino Catholic community with Tagalog Mass, choir and youth group.', ['church', 'choir', 'youth']],
            ['Tarneit Pinoy Basketball League', 'tarneit-pinoy-basketball-league', 'Sunday basketball for juniors, seniors and the over-40s.', ['basketball', 'sport', 'juniors']],
        ];
        foreach ($moreOrganisations as [$title, $slug, $summary, $tags]) {
            $make(ContentType::ORGANISATION, [
                'title' => $title, 'slug' => $slug, 'summary' => $summary,
                'content' => $summary."\n\nEveryone is welcome. Come along or send us a message.",
                'metadata' => ['approved' => true, 'contactEmail' => 'hello@example.com'],
                'tags' => $tags,
            ], $city->id);
        }

        $moreBusinesses = [
            ['Kusina ni Mang Ben', 'kusina-ni-mang-ben', 'Turo-turo lunches, lechon by the kilo on weekends, and party trays.', ['cafes-and-restaurants', 'catering'], 'St Albans VIC 3021', ['lechon', 'turo-turo', 'party trays']],
            ['Sari-Sari Asian Grocer', 'sari-sari-asian-grocer', 'Calamansi, longganisa, Lucky Me and every sawsawan you miss from home.', ['supermarkets-and-grocery'], 'Werribee VIC 3030', ['groceries', 'frozen', 'sauces']],
            ['Balikbayan Express', 'balikbayan-express', 'Door-to-door balikbayan boxes to Luzon, Visayas and Mindanao.', ['removalists-and-storage'], 'Point Cook VIC 3030', ['balikbayan box', 'freight']],
            ['Ate Joy Hair & Beauty', 'ate-joy-hair-and-beauty', 'Cuts, colour, rebonding and nails, with Tagalog spoken.', ['hairdressers-and-barbers'], 'Hoppers Crossing VIC 3029', ['hair', 'nails', 'rebond']],
            ['Kuya Rey Electrical', 'kuya-rey-electrical', 'Licensed electrician for homes and small shops across the west.', ['electricians'], 'Tarneit VIC 3029', ['electrician', 'lighting', 'switchboards']],
        ];
        foreach ($moreBusinesses as [$title, $slug, $summary, $categories, $address, $tags]) {
            $make(ContentType::BUSINESS, [
                'title' => $title, 'slug' => $slug, 'summary' => $summary,
                'content' => $summary."\n\nFamily-run and proudly Filipino. Send us a message through this page and we will get back to you.",
                'metadata' => ['approved' => true, 'categories' => array_values(array_filter($categories, fn ($c) => Categories::find($c) !== null)),
                    'address' => $address, 'contactEmail' => 'hello@example.com'],
                'tags' => $tags,
            ], $city->id);
        }

        $moreEvents = [
            ['Simbang Gabi at St Mary\'s', 'simbang-gabi-st-marys', 'Nine dawn Masses before Christmas, with bibingka and puto bumbong after.', 12, 16, '05:30', '06:30', "St Mary's Parish Hall", 'Free'],
            ['Kapamilya Christmas Fair', 'kapamilya-christmas-fair', 'Food stalls, parol displays and a gift market from Filipino small businesses.', 12, 20, '10:00', '16:00', 'Werribee Racecourse', 'Gold coin'],
            ['Bagong Taon Family Picnic', 'bagong-taon-family-picnic', 'Start the new year with a picnic, games for the kids and a potluck.', 1, 3, '11:00', '16:00', 'Point Cook Coastal Park', 'Free'],
        ];
        foreach ($moreEvents as [$title, $slug, $summary, $month, $day, $from, $to, $venue, $price]) {
            $y = $month < 12 ? $year + 1 : $year;
            $date = sprintf('%d-%02d-%02d', $y, $month, $day);
            $make(ContentType::EVENT, [
                'title' => $title, 'slug' => $slug, 'summary' => $summary,
                'content' => $summary."\n\nBring the whole family.",
                'metadata' => ['approved' => true, 'startsAt' => "{$date}T{$from}", 'endsAt' => "{$date}T{$to}", 'venue' => $venue, 'price' => $price, 'organisationId' => $organisation->id],
            ], $city->id);
        }

        $morePosts = [
            ['Our first Melbourne winter', 'our-first-melbourne-winter', 'Four seasons in one day, and where to buy a proper jacket without going broke.', ['migrants', 'winter']],
            ['Where to watch the PBA finals in the west', 'where-to-watch-pba-finals', 'The restaurants and clubs that put the games on the big screen.', ['basketball', 'PBA']],
            ['Ube everything: the best halo-halo in Melbourne', 'best-halo-halo-in-melbourne', 'We tried eight. Here are the three we would queue for again.', ['food', 'halo-halo', 'ube']],
        ];
        foreach ($morePosts as [$title, $slug, $summary, $tags]) {
            $make(ContentType::BLOG_POST, [
                'title' => $title, 'slug' => $slug, 'summary' => $summary,
                'content' => $summary."\n\nMore soon. Tell us your own tips through the blog.",
                'tags' => $tags,
            ], $blog->id);
        }

        // An event that is over, to show its report, program and suppliers. It names only made-up people.
        $bakeshop = Item::query()->where('content_type', ContentType::BUSINESS)->where('slug', 'kusina-ni-mang-ben')->where('parent_id', $city->id)->first();
        $past = Calendar::now()->subWeeks(3)->startOfWeek()->addDays(5)->format('Y-m-d');
        $make(ContentType::EVENT, [
            'title' => 'Fiesta sa Kanluran', 'slug' => 'fiesta-sa-kanluran', 'summary' => 'A day of Filipino food, dance and family games in the west.',
            'content' => "A community fiesta with food stalls, folk dance and palarong Pinoy for the kids.\n\nBring a hat and come hungry.",
            'metadata' => [
                'approved' => true, 'coBranded' => true, 'startsAt' => "{$past}T10:00", 'endsAt' => "{$past}T17:00", 'venue' => 'Wyndham Park', 'address' => 'Werribee VIC 3030',
                'organisationId' => $organisation->id, 'supplierIds' => array_values(array_filter([$bakeshop?->id])),
                'program' => "10:00 am | Opening parade\n11:00 am | Tinikling and folk dance\n12:30 pm | Lunch from the food stalls\n2:00 pm | Palarong Pinoy for the kids\n4:00 pm | Community singing",
                'report' => "The sun came out and so did the families. The tinikling dancers had the crowd clapping along, and the lechon was gone by one o'clock.\n\nSalamat to every volunteer who set up, cooked and cleaned.",
            ],
        ], $city->id);

        // One partner of each kind, shown below every page.
        $partners = [
            'accounting' => ['Bilang Tax & Accounting', 'bilang-tax-accounting', 'Tax returns, ABNs and bookkeeping for Filipino families and small businesses.',
                "## Tax time without the stress\n\nBilang Tax & Accounting helps Filipinos in Victoria with their tax returns, work-related deductions, ABN registration, BAS and bookkeeping.\n\n- Individual tax returns for workers, nurses and carers\n- Sole traders and small businesses: ABN, GST, BAS and payroll\n- Help in English and Tagalog, after hours and on weekends\n\nA proud Accounting Partner of Pinoy Central."],
            'remittance' => ['Kababayan Remit', 'kababayan-remit', 'Send money home to the Philippines with low, flat fees.',
                "## Padala, made simple\n\nKababayan Remit helps Filipinos in Australia send money to family in the Philippines: to any bank, GCash, Maya or a pera padala outlet for cash pick-up.\n\n- A flat fee on every transfer, with the exchange rate shown up front\n- Most transfers arrive the same day\n- Help in English, Tagalog and Bisaya\n\nA proud Remittance Partner of Pinoy Central."],
            'migration' => ['Tulay Migration Services', 'tulay-migration', 'Visa advice for Filipino students, skilled workers and families.',
                "## Your bridge to Australia\n\nTulay Migration Services gives visa advice and applications for students, skilled and employer-sponsored workers, partners and parents.\n\n- Student, graduate and skilled visas\n- Partner and parent visas, and bringing family over\n- Citizenship applications\n\nAdvice comes from registered migration agents. A proud Migration Agent Partner of Pinoy Central."],
            'real-estate' => ['Bahay Realty Victoria', 'bahay-realty', 'Helping Filipino families buy, sell and rent homes across Melbourne.',
                "## Your first home in Australia\n\nBahay Realty Victoria helps Filipino families find their place, from first homes in Tarneit and Point Cook to investment properties across Melbourne.\n\n- Buying, selling and renting\n- First home buyer guidance and grants explained simply\n- An agent who speaks your language\n\nA proud Australian Real Estate Partner of Pinoy Central."],
        ];
        foreach ($partners as $kind => [$title, $slug, $summary, $content]) {
            $partner = $make(ContentType::PARTNER, [
                'title' => $title, 'slug' => $slug, 'summary' => $summary, 'content' => $content,
                'metadata' => ['partnerType' => $kind, 'website' => 'https://example.com', 'cityIds' => []],
            ], null);
            if (($partner->metadata['partnerType'] ?? null) === null) {
                $editor->update($partner, ['title' => $partner->title, 'summary' => $partner->summary, 'content' => $partner->content,
                    'metadata' => [...$partner->metadata, 'partnerType' => $kind, 'cityIds' => []]], $owner);
            }
        }

        $this->command?->info('Sample content is in Melbourne: listings, a blog and posts, communities, events, and a partner of each kind.');
    }
}
