<?php

namespace Tests\Feature\Site;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Site\Calendar;
use App\Site\ContentType;

class PlaceChannelsTest extends SiteTestCase
{
    public function test_single_places_lead_on_but_more_than_one_do_not(): void
    {
        $admin = $this->admin();
        // A draft city does not count for visitors, so the redirect stays.
        $this->make(ContentType::CITY, ['title' => 'Geelong', 'slug' => 'geelong', 'parent_id' => $this->state()->id, 'status' => ItemStatus::Draft], $admin);
        $this->get('/')->assertRedirect('/cities/vic/melbourne');
        $this->get('/states/vic')->assertRedirect('/cities/vic/melbourne');
        $this->get('/states/vic/blogs')->assertOk(); // the state's channels stay reachable

        // Its managers see the draft, so for them there are two cities.
        $this->actingAs($admin)->get('/states/vic')->assertOk();
        $this->actingAs($admin)->get('/')->assertRedirect('/states/vic');

        auth()->logout();
        app()->forgetScopedInstances();
        $this->make(ContentType::CITY, ['title' => 'Ballarat', 'slug' => 'ballarat', 'parent_id' => $this->state()->id], $admin);
        $this->get('/')->assertRedirect('/states/vic');
        $this->get('/states/vic')->assertOk()->assertSee('Ballarat')->assertSee('Melbourne');
        $this->get('/cities/vic/melbourne')->assertOk()->assertSee('href="/states/vic"', false);

        $this->make(ContentType::STATE, ['title' => 'New South Wales', 'slug' => 'nsw', 'metadata' => ['code' => 'NSW']], $admin);
        $this->get('/')->assertOk()->assertSee('Ballarat');
    }

    public function test_a_city_has_its_channels(): void
    {
        // The overview features every channel equally: a row of cards each, none of them first-class.
        $overview = $this->get('/cities/vic/melbourne')->assertOk();
        $this->assertSame(4, substr_count($overview->getContent(), 'class="channel-row"'));
        foreach (['marketplace', 'blogs', 'communities', 'whats-happening'] as $channel) {
            $overview->assertSee("/cities/vic/melbourne/{$channel}", false);
        }
        foreach (['marketplace' => 'Market listings in Melbourne', 'blogs' => 'Latest from Melbourne', 'communities' => 'Communities in Melbourne',
            'whats-happening' => "What's Happening in Melbourne"] as $channel => $heading) {
            $this->get("/cities/vic/melbourne/{$channel}")->assertOk()->assertSee($heading, false);
        }
    }

    public function test_city_articles_cannot_take_a_channels_address(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/account/new/article', ['parent_id' => $this->city()->id, 'title' => 'Partners', 'slug' => 'partners'])
            ->assertSessionHasErrors('slug');
        $this->actingAs($admin)->post('/account/new/article', ['parent_id' => $this->city()->id, 'title' => 'Communities', 'publish' => '1'])->assertRedirect();
        $this->assertSame('communities-2', Item::query()->where('content_type', ContentType::ARTICLE)->value('slug'));
    }

    public function test_members_add_events_that_an_admin_approves(): void
    {
        $member = $this->member();
        $city = $this->city();
        $next = Calendar::now()->addMonthNoOverflow()->startOfMonth()->addDays(9);

        $this->actingAs($member)->get("/account/new/event?parent={$city->id}")->assertOk()->assertSee('Starts');
        $this->actingAs($member)->post('/account/new/event', [
            'parent_id' => $city->id, 'title' => 'Barrio Fiesta', 'summary' => 'Food, music and dancing',
            'starts_at' => $next->setTime(11, 0)->format('Y-m-d\TH:i'), 'ends_at' => $next->setTime(9, 0)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('ends_at');
        $this->actingAs($member)->post('/account/new/event', [
            'parent_id' => $city->id, 'title' => 'Barrio Fiesta', 'summary' => 'Food, music and dancing', 'venue' => 'Footscray Park',
            'starts_at' => $next->setTime(11, 0)->format('Y-m-d\TH:i'), 'ends_at' => $next->addDay()->setTime(17, 0)->format('Y-m-d\TH:i'),
            'price' => 'Free', 'publish' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $event = Item::query()->where('content_type', ContentType::EVENT)->firstOrFail();
        $this->assertSame(ItemStatus::Draft, $event->status);
        $this->assertSame($next->setTime(11, 0)->format('Y-m-d\TH:i'), $event->metadata['startsAt']);

        auth()->logout();
        $this->get('/cities/vic/melbourne/whats-happening/barrio-fiesta')->assertNotFound();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/account')->assertSee('Barrio Fiesta'); // waiting for review
        $this->actingAs($admin)->post("/account/items/{$event->id}/approve");
        auth()->logout();

        $this->get('/cities/vic/melbourne/whats-happening')->assertOk()->assertSee('Coming up')->assertSee('Barrio Fiesta');
        $month = $this->get('/cities/vic/melbourne/whats-happening?month='.$next->format('Y-m'))->assertOk()->assertSee($next->format('F Y'));
        $this->assertSame(2, substr_count($month->getContent(), 'class="calendar-event"'), 'A two-day event shows on both days.');
        $this->get('/cities/vic/melbourne/whats-happening?month='.$next->addMonths(2)->format('Y-m'))->assertOk()->assertDontSee('class="calendar-event"', false);
        $this->get('/cities/vic/melbourne/whats-happening?month=nonsense')->assertOk()->assertSee(Calendar::now()->format('F Y'));
        $this->get('/cities/vic/melbourne/whats-happening/barrio-fiesta')->assertOk()
            ->assertSee('Footscray Park')->assertSee('Free')->assertSee($next->format('D j M Y'));
        $this->get('/search?q=fiesta')->assertOk()->assertSee('/cities/vic/melbourne/whats-happening/barrio-fiesta', false);
    }

    public function test_past_events_drop_off_coming_up(): void
    {
        $admin = $this->admin();
        $past = Calendar::now()->subDays(3);
        $this->make(ContentType::EVENT, ['title' => 'Last week', 'slug' => 'last-week', 'parent_id' => $this->city()->id,
            'metadata' => ['approved' => true, 'startsAt' => $past->format(Calendar::FORMAT)]], $admin);

        $this->get('/cities/vic/melbourne/whats-happening?month='.$past->format('Y-m'))->assertSee('No events coming up yet.')->assertSee('Last week');
    }

    public function test_admins_add_partners_shown_below_every_page(): void
    {
        $member = $this->member();
        $this->actingAs($member)->get('/account/new/partner')->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)->post('/account/new/partner', ['title' => 'No Kind', 'publish' => '1'])->assertSessionHasErrors('partner_type');
        $this->actingAs($admin)->post('/account/new/partner', [
            'title' => 'Kabayan Remit', 'summary' => 'Send money home', 'content' => "## Why Kabayan\n\nLow fees.", 'partner_type' => 'remittance',
            'website' => 'https://example.com', 'city_ids' => [$this->city()->id], 'publish' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->make(ContentType::CITY, ['title' => 'Ballarat', 'slug' => 'ballarat', 'parent_id' => $this->state()->id], $admin);
        $this->actingAs($admin)->post('/account/new/partner', ['title' => 'Everywhere Remit', 'partner_type' => 'remittance', 'publish' => '1'])->assertRedirect();
        $this->actingAs($admin)->post('/account/new/partner', ['title' => 'Count On Us', 'partner_type' => 'accounting', 'publish' => '1'])->assertRedirect();
        auth()->logout();

        // One of each kind; a city's own partner of a kind comes before one for everywhere.
        $this->get('/cities/vic/melbourne')->assertOk()->assertSee('Remittance Partner')->assertSee('Kabayan Remit')
            ->assertDontSee('Everywhere Remit')->assertSee('Accounting Partner')->assertSee('Count On Us')->assertDontSee('Migration Agent Partner');
        $this->get('/cities/vic/ballarat/marketplace')->assertOk()->assertSee('Everywhere Remit')->assertDontSee('Kabayan Remit');
        $this->get('/blogs')->assertOk()->assertSee('Everywhere Remit')->assertSee('Count On Us');
        $this->get('/partners/kabayan-remit')->assertOk()->assertSee('Pinoy Central Remittance Partner')->assertSee('Why Kabayan')->assertSee('Melbourne');
        $this->get('/partners')->assertOk()->assertSee('Kabayan Remit');
        $this->get('/cities/vic/melbourne/partners')->assertNotFound(); // no longer a channel
    }

    public function test_a_state_has_the_same_channels_covering_its_cities(): void
    {
        $admin = $this->admin();
        $member = $this->member();
        $ballarat = $this->make(ContentType::CITY, ['title' => 'Ballarat', 'slug' => 'ballarat', 'parent_id' => $this->state()->id], $admin);
        $this->business($member, 'Tita Linda Bakery');
        $when = Calendar::now()->addDays(2)->setTime(18, 0);
        $this->make(ContentType::EVENT, ['title' => 'Ballarat Fiesta', 'slug' => 'ballarat-fiesta', 'parent_id' => $ballarat->id,
            'metadata' => ['approved' => true, 'startsAt' => $when->format(Calendar::FORMAT)]], $admin);
        $this->make(ContentType::BLOG, ['title' => 'Ballarat Pinoys', 'slug' => 'ballarat-pinoys', 'parent_id' => $ballarat->id], $admin);

        $overview = $this->get('/states/vic')->assertOk()->assertSee('Cities in Victoria')->assertSee('Ballarat Fiesta')->assertSee('Tita Linda Bakery');
        $this->assertSame(4, substr_count($overview->getContent(), 'class="channel-row"'));
        $this->get('/states/vic/marketplace')->assertOk()->assertSee('Tita Linda Bakery');
        $this->get('/states/vic/whats-happening?month='.$when->format('Y-m'))->assertOk()->assertSee('Ballarat Fiesta');
        $this->get('/states/vic/blogs')->assertOk()->assertSee('Ballarat Pinoys');
        $this->get('/states/vic/communities')->assertOk()->assertSee('Communities in Victoria');
        $this->get('/cities/vic/melbourne/whats-happening')->assertOk()->assertDontSee('Ballarat Fiesta');
    }
}
