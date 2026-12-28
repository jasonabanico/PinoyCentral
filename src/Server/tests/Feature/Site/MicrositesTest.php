<?php

namespace Tests\Feature\Site;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use App\Site\Calendar;
use App\Site\ContentType;

/** Stage 2: the small sites of events, organisers, suppliers, community organisations and ambassadors. */
class MicrositesTest extends SiteTestCase
{
    private function organisation(User $owner, string $title = 'Bayanihan Club'): Item
    {
        return $this->make(ContentType::ORGANISATION, ['title' => $title, 'slug' => str($title)->slug()->value(), 'summary' => 'We help.',
            'parent_id' => $this->city()->id, 'metadata' => ['approved' => true]], $owner);
    }

    private function event(User $owner, array $metadata = [], string $title = 'Fiesta', int $days = 10): Item
    {
        return $this->make(ContentType::EVENT, ['title' => $title, 'slug' => str($title)->slug()->value(), 'summary' => 'Come along.', 'parent_id' => $this->city()->id,
            'metadata' => $metadata + ['approved' => true, 'startsAt' => Calendar::now()->addDays($days)->format(Calendar::FORMAT)]], $owner);
    }

    private function ambassador(string $username = 'maria', string $name = 'Maria Santos'): Item
    {
        $user = $this->member($username, "{$username}@example.com");
        $profile = Item::query()->where('content_type', ContentType::PROFILE)->where('owner_id', (string) $user->id)->firstOrFail();
        $profile->metadata = [...$profile->metadata, 'ambassador' => true, 'displayName' => $name];
        $profile->save();
        app()->forgetScopedInstances();

        return $profile;
    }

    private function url(string $slug = 'fiesta'): string
    {
        return "/cities/vic/melbourne/whats-happening/{$slug}";
    }

    private function form(Item $event, array $changes = []): array
    {
        $m = $event->metadata;

        return $changes + ['title' => $event->title, 'summary' => $event->summary, 'parent_id' => $event->parent_id, 'starts_at' => $m['startsAt'], 'publish' => 1,
            'organisation_id' => $m['organisationId'] ?? null, 'supplier_ids' => $m['supplierIds'] ?? [], 'ambassador_ids' => $m['ambassadorIds'] ?? []];
    }

    public function test_an_event_shows_its_program_and_everyone_taking_part(): void
    {
        $owner = $this->member();
        $host = $this->organisation($owner);
        $supplier = $this->business($owner);
        $ambassador = $this->ambassador();
        $this->event($owner, ['organisationId' => $host->id, 'supplierIds' => [$supplier->id], 'ambassadorIds' => [$ambassador->id], 'coBranded' => true,
            'program' => "10:00 am | Opening <b>parade</b>\n\nTinikling", 'website' => 'https://example.com/tickets', 'report' => 'Too early to tell.']);

        $this->get($this->url())->assertOk()
            ->assertSee('A Pinoy Central event')->assertSee('10:00 am')->assertSee('Opening <b>parade</b>')->assertSee('Tinikling')
            ->assertSee('Bayanihan Club')->assertSee('Tita Linda Bakery')->assertSee('Maria Santos')->assertSee('Details and tickets')
            ->assertDontSee('Too early to tell.');

        // Each of them lists the event on their own page.
        foreach (['/organisations/bayanihan-club', '/market/vic/melbourne/tita-linda-bakery', '/users/maria'] as $page) {
            $this->get($page)->assertOk()->assertSee('Coming up')->assertSee('Fiesta')->assertDontSee('Past events');
        }
    }

    public function test_after_the_event_the_same_address_leads_with_the_report(): void
    {
        $owner = $this->member();
        $host = $this->organisation($owner);
        $this->event($owner, ['organisationId' => $host->id, 'report' => 'Over **500** people came.', 'website' => 'https://example.com/tickets'], days: -3);
        $this->event($owner, [], 'Quiet one', -5);

        $this->get($this->url())->assertOk()->assertSee('This event has finished')->assertSeeInOrder(['How it went', '<strong>500</strong>', 'About this event'], false)
            ->assertDontSee('Details and tickets');
        $this->get('/organisations/bayanihan-club')->assertSee('Past events')->assertSee('Fiesta');
        $this->get('/cities/vic/melbourne/whats-happening')->assertOk()->assertViewHas('reports', fn ($r) => $r->pluck('title')->all() === ['Fiesta']);
    }

    public function test_an_unapproved_event_is_not_on_its_hosts_page(): void
    {
        $owner = $this->member();
        $host = $this->organisation($owner);
        $this->make(ContentType::EVENT, ['title' => 'Secret', 'slug' => 'secret', 'parent_id' => $this->city()->id, 'status' => ItemStatus::Draft,
            'metadata' => ['organisationId' => $host->id, 'startsAt' => Calendar::now()->addDay()->format(Calendar::FORMAT)]], $owner);

        $this->get('/organisations/bayanihan-club')->assertOk()->assertDontSee('Secret');
        $this->get($this->url('secret'))->assertNotFound();
    }

    public function test_a_business_can_host_and_its_managers_run_the_event(): void
    {
        $organiser = $this->member('ben', 'ben@example.com');
        $business = $this->business($organiser, 'Fiesta Events Co');
        $event = $this->event($this->admin(), ['organisationId' => $business->id]);

        $this->actingAs($organiser)->get("/account/items/{$event->id}/edit")->assertOk();
        $this->actingAs($organiser)->put("/account/items/{$event->id}", $this->form($event, ['program' => '9 am | Mass']))->assertSessionHasNoErrors();
        $this->get($this->url())->assertSee('Fiesta Events Co')->assertSee('Mass');
        $this->actingAs($this->member())->get("/account/items/{$event->id}/edit")->assertForbidden();
    }

    public function test_a_member_cannot_add_others_names_to_an_approved_event(): void
    {
        $owner = $this->member();
        $theirs = $this->organisation($this->admin(), 'Consular Friends');
        $mine = $this->organisation($owner);
        $supplier = $this->business($this->member('ben', 'ben@example.com'));
        $ambassador = $this->ambassador();
        $event = $this->event($owner);
        $this->actingAs($owner);

        foreach (['organisation_id' => $theirs->id, 'supplier_ids' => [$supplier->id], 'ambassador_ids' => [$ambassador->id]] as $field => $value) {
            $this->put("/account/items/{$event->id}", $this->form($event, [$field => $value]))->assertSessionHasErrors($field);
        }
        $this->put("/account/items/{$event->id}", $this->form($event, ['organisation_id' => $mine->id, 'co_branded' => 1]))->assertSessionHasNoErrors();
        $saved = Item::query()->findOrFail($event->id);
        $this->assertSame($mine->id, $saved->metadata['organisationId']);
        $this->assertArrayNotHasKey('coBranded', $saved->metadata, 'Only a site admin gives the mark.');

        $this->actingAs(User::query()->where('is_admin', true)->first())
            ->put("/account/items/{$event->id}", $this->form($event, ['supplier_ids' => [$supplier->id], 'co_branded' => 1]))->assertSessionHasNoErrors();
        $this->assertTrue(Item::query()->findOrFail($event->id)->metadata['coBranded']);

        // What an admin added stays when the owner saves again.
        app()->forgetScopedInstances();
        $this->actingAs($owner)->put("/account/items/{$event->id}", $this->form(Item::query()->findOrFail($event->id)))->assertSessionHasNoErrors();
        $saved = Item::query()->findOrFail($event->id);
        $this->assertTrue($saved->metadata['coBranded']);
        $this->assertSame([$supplier->id], $saved->metadata['supplierIds']);
    }

    public function test_the_form_does_not_offer_other_members_drafts(): void
    {
        $this->make(ContentType::ORGANISATION, ['title' => 'Hidden Club', 'slug' => 'hidden-club', 'status' => ItemStatus::Draft], $this->admin());
        $owner = $this->member();
        $this->make(ContentType::ORGANISATION, ['title' => 'My New Club', 'slug' => 'my-new-club', 'status' => ItemStatus::Draft], $owner);

        $this->actingAs($owner)->get('/account/new/event')->assertOk()->assertSee('My New Club')->assertDontSee('Hidden Club');
    }

    public function test_only_a_site_admin_makes_an_ambassador(): void
    {
        $member = $this->member();
        $profile = Item::query()->where('content_type', ContentType::PROFILE)->firstOrFail();
        $this->get('/users/juan')->assertDontSee('site admins only');
        $this->actingAs($member)->put("/account/ambassadors/{$profile->id}", ['ambassador' => 1, 'display_name' => 'Ambassador'])->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/users/juan')->assertSee('Make a community ambassador');
        $this->actingAs($admin)->put("/account/ambassadors/{$profile->id}", ['ambassador' => 1, 'display_name' => 'Juan dela Cruz'])->assertRedirect();
        $this->get('/ambassadors')->assertOk()->assertSee('Juan dela Cruz');

        // Saving their own profile keeps it, and cannot change the name.
        app()->forgetScopedInstances();
        $this->actingAs($member)->put('/account/profile', ['name' => 'Juan', 'username' => 'juan', 'public' => 1, 'display_name' => 'Someone Else',
            'social_facebook' => 'https://www.facebook.com/juan'])->assertSessionHasNoErrors();
        $this->get('/users/juan')->assertSee('Juan dela Cruz')->assertSee('https://www.facebook.com/juan')->assertDontSee('Someone Else');

        app()->forgetScopedInstances();
        $this->actingAs($admin)->put("/account/ambassadors/{$profile->id}", ['ambassador' => 0])->assertRedirect();
        $this->get('/ambassadors')->assertDontSee('Juan dela Cruz');
        $this->get('/users/juan')->assertDontSee('Juan dela Cruz');
    }

    public function test_an_admin_called_admin_can_save_their_profile(): void
    {
        $user = $this->member('admin', 'boss@example.com');
        $this->actingAs($user)->put('/account/profile', ['name' => 'Boss', 'username' => 'admin', 'public' => 1])->assertSessionHasNoErrors();
        app()->forgetScopedInstances();
        $this->actingAs($this->member())->put('/account/profile', ['name' => 'Juan', 'username' => 'support', 'public' => 1])->assertSessionHasErrors('username');
    }

    public function test_an_ambassadors_stories_carry_their_name(): void
    {
        $ambassador = $this->ambassador();
        $user = User::query()->findOrFail($ambassador->owner_id);
        $event = $this->event($this->member());
        $this->make(ContentType::ARTICLE, ['title' => 'Behind the parade', 'slug' => 'behind-the-parade', 'parent_id' => $event->id, 'content' => 'Hi'], $user);

        $this->get($this->url().'/behind-the-parade')->assertOk()->assertSee('Maria Santos')->assertSee('Fiesta');
        $this->get($this->url())->assertSee('Stories from this event')->assertSee('Behind the parade');
        $this->get('/users/maria')->assertSee('Latest stories')->assertSee('Behind the parade');
    }

    public function test_social_links_must_be_on_their_own_site(): void
    {
        $owner = $this->member();
        $organisation = $this->organisation($owner);
        $form = ['title' => $organisation->title, 'parent_id' => $organisation->parent_id, 'publish' => 1];
        $this->actingAs($owner);
        foreach (['https://facebook.com.evil.example/x', 'https://notfacebook.com/x', 'http://facebook.com/x', 'javascript:alert(1)'] as $bad) {
            $this->put("/account/items/{$organisation->id}", $form + ['social_facebook' => $bad])->assertSessionHasErrors('social_facebook');
        }
        $this->put("/account/items/{$organisation->id}", $form + ['social_facebook' => 'https://www.facebook.com/bayanihan'])->assertSessionHasNoErrors();
        $this->get('/organisations/bayanihan-club')->assertSee('https://www.facebook.com/bayanihan')->assertSee('Add an event');
    }

    public function test_an_event_has_stories_but_no_blog(): void
    {
        $owner = $this->member();
        $event = $this->event($owner);
        $this->actingAs($owner)->get("/account/new/article?parent={$event->id}")->assertOk();
        $this->actingAs($owner)->get("/account/new/blog?parent={$event->id}")->assertNotFound();
        $this->actingAs($owner)->get('/account')->assertOk();
    }
}
