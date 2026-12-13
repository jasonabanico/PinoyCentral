<?php

namespace Tests\Feature\Site;

use App\Models\Item;
use App\Site\ContentType;

class MemberAreaTest extends SiteTestCase
{
    public function test_joining_makes_an_account_and_a_public_profile(): void
    {
        $this->post('/register', [
            'name' => 'Juan dela Cruz', 'username' => 'juan-dc', 'email' => 'juan@example.com',
            'password' => 'Mabuhay2026', 'password_confirmation' => 'Mabuhay2026',
        ])->assertRedirect('/account');

        $this->assertAuthenticated();
        $this->get('/account')->assertOk()->assertSee('Kumusta, juan-dc');
        auth()->logout();
        $this->get('/users/juan-dc')->assertOk()->assertSee('juan-dc')->assertDontSee('Juan dela Cruz');

        // The same account signs in to the RegalCms admin API.
        $this->postJson('/api/auth/login', ['email' => 'juan@example.com', 'password' => 'Mabuhay2026'])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_usernames_are_unique_and_some_are_reserved(): void
    {
        $this->member('juan');
        $this->post('/register', ['name' => 'X', 'username' => 'juan', 'email' => 'x@example.com', 'password' => 'Mabuhay2026', 'password_confirmation' => 'Mabuhay2026'])
            ->assertSessionHasErrors('username');
        $this->post('/register', ['name' => 'X', 'username' => 'admin', 'email' => 'x@example.com', 'password' => 'Mabuhay2026', 'password_confirmation' => 'Mabuhay2026'])
            ->assertSessionHasErrors('username');
    }

    public function test_a_members_listing_waits_for_an_admin_before_it_is_public(): void
    {
        $member = $this->member();
        $this->actingAs($member)->post('/account/new/business', [
            'parent_id' => $this->city()->id,
            'title' => "Aling Nena's Sari-Sari",
            'summary' => 'Filipino groceries and snacks',
            'categories' => ['supermarkets-and-grocery'],
            'contact_email' => 'nena@example.com',
            'publish' => '1',
        ])->assertRedirect();

        $listing = Item::query()->where('content_type', ContentType::BUSINESS)->firstOrFail();
        $this->assertSame('aling-nenas-sari-sari', $listing->slug);
        $this->assertSame('Draft', $listing->status->value);
        $this->assertSame([$this->state()->id, $this->city()->id], $listing->ancestor_ids);

        auth()->logout();
        $this->get('/market/vic/melbourne/aling-nenas-sari-sari')->assertNotFound();
        $this->actingAs($member)->get('/market/vic/melbourne/aling-nenas-sari-sari')->assertOk();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/account')->assertSee('Waiting for review')->assertSee('Aling Nena&#039;s Sari-Sari', false);
        $this->actingAs($admin)->post("/account/items/{$listing->id}/approve")->assertRedirect();

        auth()->logout();
        $this->get('/market/vic/melbourne/aling-nenas-sari-sari')->assertOk();
        $this->get('/market/vic/melbourne?q=groceries')->assertSee('Aling Nena&#039;s Sari-Sari', false);
    }

    public function test_members_cannot_publish_or_feature_their_own_listing(): void
    {
        $member = $this->member();
        $this->actingAs($member)->post('/account/new/business', [
            'parent_id' => $this->city()->id, 'title' => 'Lutong Bahay', 'categories' => ['cafes-and-restaurants'],
            'publish' => '1', 'featured_until' => '2099-01-01',
        ]);
        $listing = Item::query()->where('content_type', ContentType::BUSINESS)->firstOrFail();
        $this->assertSame('Draft', $listing->status->value);
        $this->assertArrayNotHasKey('featuredUntil', $listing->metadata);
    }

    public function test_listing_slugs_are_unique_within_a_city(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/account/new/city', ['parent_id' => $this->state()->id, 'title' => 'Geelong', 'publish' => '1'])->assertRedirect();
        $geelong = $this->city('geelong');

        $data = ['title' => 'Jollibee', 'slug' => 'jollibee', 'categories' => ['takeaway-and-fast-food'], 'publish' => '1'];
        $this->actingAs($admin)->post('/account/new/business', $data + ['parent_id' => $this->city()->id])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/account/new/business', $data + ['parent_id' => $this->city()->id])->assertSessionHasErrors('slug');
        $this->actingAs($admin)->post('/account/new/business', $data + ['parent_id' => $geelong->id])->assertSessionHasNoErrors();

        $this->get('/market/vic/melbourne/jollibee')->assertOk();
        $this->get('/market/vic/geelong/jollibee')->assertOk();
    }

    public function test_members_write_articles_and_blogs_on_their_own_profile(): void
    {
        $member = $this->member();
        $profile = $member->profile();

        $this->actingAs($member)->post('/account/new/article', ['parent_id' => $profile->id, 'title' => 'Why I came to Melbourne', 'content' => 'Para sa pamilya.', 'publish' => '1'])->assertRedirect();
        $this->actingAs($member)->post('/account/new/blog', ['parent_id' => $profile->id, 'title' => 'Juan in Oz', 'publish' => '1'])->assertRedirect();
        $blog = Item::query()->where('content_type', ContentType::BLOG)->firstOrFail();
        $this->actingAs($member)->post('/account/new/blog-post', ['parent_id' => $blog->id, 'title' => 'First winter', 'content' => 'Ang lamig!', 'publish' => '1'])->assertRedirect();

        auth()->logout();
        $this->get('/users/juan/why-i-came-to-melbourne')->assertOk()->assertSee('Para sa pamilya.');
        $this->get('/users/juan?tab=blogs')->assertOk()->assertSee('Juan in Oz');
        $this->get('/blogs/juan-in-oz/first-winter')->assertOk()->assertSee('Ang lamig!');
    }

    public function test_state_and_city_articles_and_blogs_are_written_by_their_managers(): void
    {
        $member = $this->member();
        $city = $this->city();

        $this->actingAs($member)->get("/account/new/article?parent={$city->id}")->assertForbidden();
        $this->actingAs($member)->post('/account/new/blog', ['parent_id' => $this->state()->id, 'title' => 'Nope'])->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)->post("/account/items/{$city->id}/managers", ['email' => 'juan@example.com'])->assertSessionHasNoErrors();

        $this->actingAs($member)->post('/account/new/article', ['parent_id' => $city->id, 'title' => 'Filipino Melbourne guide', 'publish' => '1'])->assertRedirect();
        $this->actingAs($member)->post('/account/new/blog', ['parent_id' => $city->id, 'title' => 'Melbourne Kababayan', 'publish' => '1'])->assertRedirect();
        $this->actingAs($admin)->post('/account/new/article', ['parent_id' => $this->state()->id, 'title' => 'Victoria at a glance', 'publish' => '1'])->assertRedirect();

        auth()->logout();
        $this->get('/cities/vic/melbourne/filipino-melbourne-guide')->assertOk();
        $this->get('/cities/vic/melbourne/blogs')->assertSee('Filipino Melbourne guide')->assertSee('Melbourne Kababayan');
        $this->get('/blogs/melbourne-kababayan')->assertOk();
        $this->get('/states/vic/victoria-at-a-glance')->assertOk();
        $this->get('/states/vic/blogs')->assertSee('Victoria at a glance')->assertSee('Melbourne Kababayan');

        // A city manager does not run the state.
        $this->actingAs($member)->get("/account/new/article?parent={$this->state()->id}")->assertForbidden();
    }

    public function test_only_admins_add_places(): void
    {
        $member = $this->member();
        $this->actingAs($member)->get('/account/new/state')->assertForbidden();
        $this->actingAs($member)->post('/account/new/city', ['parent_id' => $this->state()->id, 'title' => 'Ballarat'])->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)->post('/account/new/state', ['title' => 'New South Wales', 'slug' => 'nsw', 'code' => 'nsw', 'publish' => '1'])->assertRedirect();
        $nsw = $this->state('nsw');
        $this->assertSame('NSW', $nsw->metadata['code']);
        $this->actingAs($admin)->post('/account/new/city', ['parent_id' => $nsw->id, 'title' => 'Sydney', 'publish' => '1'])->assertRedirect();

        auth()->logout();
        $this->get('/cities/nsw/sydney')->assertOk();
    }

    public function test_organisations_list_their_member_businesses(): void
    {
        $member = $this->member();
        $this->actingAs($member)->post('/account/new/organisation', [
            'parent_id' => $this->city()->id, 'title' => 'Filipino Community Council of Victoria', 'slug' => 'fccv',
            'summary' => 'The peak body', 'publish' => '1',
        ])->assertRedirect();
        $organisation = Item::query()->where('content_type', ContentType::ORGANISATION)->firstOrFail();
        $this->get('/organisations/fccv')->assertOk(); // the owner sees it while it waits

        auth()->logout();
        $this->get('/organisations/fccv')->assertNotFound();

        $admin = $this->admin();
        $this->actingAs($admin)->post("/account/items/{$organisation->id}/approve");
        $this->business($member, 'Tita Linda Bakery', ['organisationIds' => [$organisation->id]]);

        auth()->logout();
        $this->get('/organisations')->assertOk()->assertSee('Filipino Community Council of Victoria');
        $this->get('/organisations/fccv')->assertOk()->assertSee('Member businesses')->assertSee('Tita Linda Bakery');
        $this->get('/cities/vic/melbourne/communities')->assertSee('Communities in Melbourne')->assertSee('Filipino Community Council of Victoria');
        $this->get('/market/vic/melbourne/tita-linda-bakery')->assertSee('Member of');
    }

    public function test_others_cannot_edit_a_members_things(): void
    {
        $owner = $this->member();
        $listing = $this->business($owner);
        $other = $this->member('pedro', 'pedro@example.com');

        $this->actingAs($other)->get("/account/items/{$listing->id}/edit")->assertForbidden();
        $this->actingAs($other)->put("/account/items/{$listing->id}", ['title' => 'Hacked'])->assertForbidden();
        $this->actingAs($other)->delete("/account/items/{$listing->id}")->assertForbidden();
        $this->actingAs($owner)->get("/account/items/{$listing->id}/edit")->assertOk();
    }

    public function test_moving_a_listing_to_another_city_moves_its_address(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/account/new/city', ['parent_id' => $this->state()->id, 'title' => 'Geelong', 'publish' => '1']);
        $listing = $this->business($admin);
        $this->make(ContentType::ARTICLE, ['title' => 'Menu', 'slug' => 'menu', 'parent_id' => $listing->id], $admin);

        $this->actingAs($admin)->put("/account/items/{$listing->id}", [
            'parent_id' => $this->city('geelong')->id, 'title' => $listing->title, 'slug' => $listing->slug,
            'categories' => ['bakeries-and-pastry-shops'], 'publish' => '1',
        ])->assertSessionHasNoErrors();

        $article = Item::query()->where('content_type', ContentType::ARTICLE)->firstOrFail();
        $this->assertSame([$this->state()->id, $this->city('geelong')->id, $listing->id], $article->ancestor_ids);
        auth()->logout();
        $this->get('/market/vic/geelong/tita-linda-bakery/menu')->assertOk();
        $this->get('/market/vic/melbourne/tita-linda-bakery')->assertNotFound();
    }

    public function test_every_form_opens(): void
    {
        $admin = $this->admin();
        $member = $this->member();
        $listing = $this->business($member);
        $blog = $this->make(ContentType::BLOG, ['title' => 'News', 'slug' => 'news', 'parent_id' => $this->city()->id], $admin);

        foreach (['state', 'city', 'business', 'organisation'] as $type) {
            $this->actingAs($admin)->get("/account/new/{$type}")->assertOk();
        }
        // An account without a profile (made through the admin API, say) is sent to make one first.
        $this->actingAs($admin)->get('/account/new/article')->assertRedirect('/account/profile');
        $this->actingAs($member)->get('/account/new/article')->assertOk();
        $this->actingAs($member)->get('/account/new/blog')->assertOk();
        $this->actingAs($admin)->get("/account/new/blog-post?parent={$blog->id}")->assertOk();
        foreach ([$this->state(), $this->city(), $listing, $blog] as $item) {
            $this->actingAs($admin)->get("/account/items/{$item->id}/edit")->assertOk()->assertSee('Managers');
        }
        $this->actingAs($member)->get('/account')->assertOk()->assertSee('Tita Linda Bakery');
        $this->actingAs($member)->get('/account/profile')->assertOk();
    }
}
