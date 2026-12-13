<?php

namespace Tests\Feature\Site;

use App\Models\Item;
use Database\Seeders\SampleContentSeeder;

class SampleContentTest extends SiteTestCase
{
    public function test_every_melbourne_channel_gets_a_sample_once(): void
    {
        $this->admin();
        $this->seed(SampleContentSeeder::class);
        $count = Item::query()->count();
        app()->forgetScopedInstances();
        $this->seed(SampleContentSeeder::class);
        $this->assertSame($count, Item::query()->count(), 'Running it again adds nothing.');

        $this->get('/cities/vic/melbourne')->assertOk()
            ->assertSee("Lola Nena's Bakeshop")->assertSee("A Filipino food trip through Melbourne's west")
            ->assertSee('Bayanihan Seniors of Wyndham')->assertSee('Pasko sa Werribee: Parol Night')
            ->assertSee('Accounting Partner')->assertSee('Remittance Partner')->assertSee('Migration Agent Partner')->assertSee('Australian Real Estate Partner')
            ->assertDontSee('No listings yet.')->assertDontSee('No posts yet.')->assertDontSee('No organisations yet.')
            ->assertDontSee('Nothing coming up yet.');
        $this->get('/blogs')->assertOk()->assertSee('Bahay Realty Victoria'); // the partners are below every page
        $this->get('/market/vic/melbourne/lola-nenas-bakeshop')->assertOk()->assertSee('Bayanihan Seniors of Wyndham');
        $this->get('/cities/vic/melbourne/whats-happening/pasko-sa-werribee-parol-night')->assertOk()->assertSee('Hosted by');
        $this->get('/partners/kababayan-remit')->assertOk();
    }
}
