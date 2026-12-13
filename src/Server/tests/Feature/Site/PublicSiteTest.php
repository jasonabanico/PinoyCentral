<?php

namespace Tests\Feature\Site;

use App\Enums\ItemStatus;
use App\Site\ContentType;

class PublicSiteTest extends SiteTestCase
{
    public function test_starts_with_victoria_and_melbourne(): void
    {
        // One state with one city: the home page, the list of states and the state all lead to the city.
        $this->get('/')->assertRedirect('/cities/vic/melbourne');
        $this->get('/states')->assertRedirect('/cities/vic/melbourne');
        $this->get('/states/vic')->assertRedirect('/cities/vic/melbourne');

        config(['site.collapse_single_places' => false]);
        $this->get('/')->assertOk()->assertSee('Melbourne');
        $this->get('/states')->assertOk()->assertSee('Victoria')->assertSee('/cities/vic/melbourne', false);
        $this->get('/states/vic')->assertOk()->assertSee('Cities in Victoria')->assertSee('Melbourne');
        $this->get('/cities/vic/melbourne')->assertOk()->assertSee('Marketplace')->assertSee('Communities');
        $this->get('/cities/vic/melbourne/marketplace')->assertOk()->assertSee('Market listings in Melbourne');
        $this->get('/states/nsw')->assertNotFound();
        $this->get('/cities/vic/geelong')->assertNotFound();
    }

    public function test_market_lists_public_listings_by_place_and_category(): void
    {
        $owner = $this->member();
        $this->business($owner, 'Tita Linda Bakery');
        $this->business($owner, 'Kabayan Remit', ['categories' => ['banks-and-credit-unions']], 'Send money home to the Philippines.');

        $this->get('/market')->assertOk()->assertSee('Tita Linda Bakery')->assertSee('Kabayan Remit');
        $this->get('/market/vic/melbourne')->assertOk()->assertSee('Tita Linda Bakery');
        $this->get('/cities/vic/melbourne/marketplace?category=bakeries-and-pastry-shops')
            ->assertOk()->assertSee('Tita Linda Bakery')->assertDontSee('Kabayan Remit');
        $this->get('/states/vic/marketplace')->assertOk()->assertSee('Tita Linda Bakery')->assertSee('Kabayan Remit');
        config(['site.collapse_single_places' => false]);
        $this->get('/states/vic')->assertSee('Browse all 2 listings');
    }

    public function test_market_text_search_uses_regalcms_search(): void
    {
        $owner = $this->member();
        $this->business($owner, 'Tita Linda Bakery');
        $this->business($owner, 'Kabayan Remit', ['categories' => ['banks-and-credit-unions']], 'Send money home to the Philippines.');

        $this->get('/market/vic/melbourne?q=ensaymada')->assertOk()
            ->assertSee('1 listing found in Melbourne')->assertSee('Tita Linda Bakery')->assertDontSee('Kabayan Remit');
        $this->get('/search?q=ensaymada')->assertOk()->assertSee('/market/vic/melbourne/tita-linda-bakery', false);
    }

    public function test_listing_profile_and_its_articles(): void
    {
        $owner = $this->member();
        $business = $this->business($owner);
        $this->make(ContentType::ARTICLE, ['title' => 'Our menu', 'slug' => 'menu', 'content' => '## Breads', 'parent_id' => $business->id], $owner);

        $this->get('/market/vic/melbourne/tita-linda-bakery')->assertOk()
            ->assertSee('Tita Linda Bakery')->assertSee('Contact Tita Linda Bakery')
            ->assertDontSee('linda@example.com');
        $this->get('/market/vic/melbourne/tita-linda-bakery?tab=articles')->assertOk()->assertSee('Our menu');
        $this->get('/market/vic/melbourne/tita-linda-bakery/menu')->assertOk()->assertSee('<h2>Breads</h2>', false);
    }

    public function test_drafts_are_hidden_from_the_public_but_not_from_their_author(): void
    {
        $owner = $this->member();
        $profile = $owner->profile();
        $this->make(ContentType::ARTICLE, ['title' => 'Draft thoughts', 'slug' => 'draft-thoughts', 'parent_id' => $profile->id, 'status' => ItemStatus::Draft], $owner);

        $this->get('/users/juan/draft-thoughts')->assertNotFound();
        $this->actingAs($owner)->get('/users/juan/draft-thoughts')->assertOk()->assertSee('Draft');
    }

    public function test_markdown_is_rendered_without_raw_html(): void
    {
        $owner = $this->member();
        $this->make(ContentType::ARTICLE, [
            'title' => 'Hello', 'slug' => 'hello', 'parent_id' => $owner->profile()->id,
            'content' => "**Kumusta**\n\n<script>alert(1)</script>\n\n[x](javascript:alert(1))",
        ], $owner);

        $this->get('/users/juan/hello')->assertOk()
            ->assertSee('<strong>Kumusta</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('javascript:alert', false);
    }

    public function test_contact_form_records_the_enquiry_and_hides_the_address(): void
    {
        $business = $this->business($this->member());

        $this->post('/market/vic/melbourne/tita-linda-bakery/contact', [
            'name' => 'Maria', 'email' => 'maria@example.com', 'category' => 'Request a quote', 'message' => 'Lechon for 30?',
        ])->assertRedirect('/market/vic/melbourne/tita-linda-bakery?sent=1#contact');

        $this->assertDatabaseHas('ledger_entries', ['kind' => 'enquiry', 'subject_item_id' => $business->id, 'text' => 'Request a quote']);

        // A robot filling the hidden field is told it worked, and nothing is recorded.
        $this->post('/market/vic/melbourne/tita-linda-bakery/contact', [
            'name' => 'Bot', 'email' => 'bot@example.com', 'category' => 'Other', 'message' => 'spam', 'website' => 'http://spam',
        ])->assertRedirect();
        $this->assertDatabaseCount('ledger_entries', 1);
    }

    public function test_blogs_of_places_and_members(): void
    {
        $owner = $this->member();
        $admin = $this->admin();
        $blog = $this->make(ContentType::BLOG, ['title' => 'Melbourne Pinoy News', 'slug' => 'melbourne-pinoy-news', 'parent_id' => $this->city()->id], $admin);
        $this->make(ContentType::BLOG_POST, ['title' => 'Simbang Gabi schedule', 'slug' => 'simbang-gabi', 'summary' => 'Dawn masses', 'parent_id' => $blog->id], $owner);

        $this->get('/blogs')->assertOk()->assertSee('Melbourne Pinoy News')->assertSee('Simbang Gabi schedule');
        $this->get('/blogs/melbourne-pinoy-news')->assertOk()->assertSee('Simbang Gabi schedule')->assertSee('by');
        $this->get('/blogs/melbourne-pinoy-news/simbang-gabi')->assertOk()->assertSee('/users/juan', false);
        $this->get('/cities/vic/melbourne/blogs')->assertOk()->assertSee('Melbourne Pinoy News')->assertSee('Simbang Gabi schedule');
    }
}
