<?php

namespace Tests\Feature\Site;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use App\Site\ContentType;
use App\Site\Editor;
use Database\Seeders\PlacesSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class SiteTestCase extends TestCase
{
    // Truncation, not transactions: MySQL full-text search only sees committed rows.
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('search:indexes');
        $this->seed(PlacesSeeder::class);
        app()->forgetScopedInstances();
    }

    protected function state(string $slug = 'vic'): Item
    {
        return Item::query()->where('content_type', ContentType::STATE)->where('slug', $slug)->firstOrFail();
    }

    protected function city(string $slug = 'melbourne'): Item
    {
        return Item::query()->where('content_type', ContentType::CITY)->where('slug', $slug)->firstOrFail();
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'email' => 'admin@example.com']);
    }

    /** A member with a public profile. */
    protected function member(string $username = 'juan', string $email = 'juan@example.com'): User
    {
        $user = User::factory()->create(['email' => $email, 'name' => ucfirst($username)]);
        $this->make(ContentType::PROFILE, ['title' => $user->name, 'slug' => $username, 'status' => ItemStatus::Published], $user);

        return $user;
    }

    protected function make(string $type, array $values, User $owner): Item
    {
        $item = app(Editor::class)->create($type, $values + ['status' => ItemStatus::Published], $owner);
        app()->forgetScopedInstances();

        return $item;
    }

    /** A public, approved Market listing in Melbourne. */
    protected function business(User $owner, string $title = 'Tita Linda Bakery', array $metadata = [], string $summary = 'Pan de sal and ensaymada, baked daily.'): Item
    {
        return $this->make(ContentType::BUSINESS, [
            'title' => $title,
            'slug' => Str::slug($title),
            'summary' => $summary,
            'parent_id' => $this->city()->id,
            'metadata' => $metadata + ['approved' => true, 'categories' => ['bakeries-and-pastry-shops'], 'contactEmail' => 'linda@example.com'],
        ], $owner);
    }
}
