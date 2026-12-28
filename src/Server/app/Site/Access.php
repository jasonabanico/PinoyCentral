<?php

namespace App\Site;

use App\Enums\ItemStatus;
use App\Enums\ItemVisibility;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Who may see and who may change an Item, the counterpart of LocalHubs' visibility and resource
 * authorisation services.
 *
 * Seeing: anyone sees an Item that is Published and Public and whose parents are too. Its managers
 * also see it as a draft.
 *
 * Managing: a site admin manages everything. Otherwise a member manages what they own (owner_id)
 * and what they were made a manager of (item_managers). An article or blog is managed by whoever
 * manages what it belongs to; an event also by whoever manages its host; a blog post by whoever manages its blog, and by its author. A city is
 * also managed by its state's managers.
 */
class Access
{
    /** @var array<string, string[]> item id => manager user ids */
    private array $grants = [];

    public function __construct(private readonly Catalog $catalog) {}

    public static function isPublic(Item $item): bool
    {
        return $item->status === ItemStatus::Published && $item->visibility === ItemVisibility::Public;
    }

    public function canView(?User $user, ?Item $item): bool
    {
        if ($item === null) {
            return false;
        }
        if ($this->canManage($user, $item)) {
            return true;
        }
        if (! self::isPublic($item)) {
            return false;
        }

        return $item->parent_id === null || $this->canView($user, $this->catalog->find($item->parent_id));
    }

    public function canManage(?User $user, ?Item $item): bool
    {
        if ($user === null || $item === null) {
            return false;
        }
        if ($user->is_admin) {
            return true;
        }
        if ($item->owner_id === (string) $user->id || $this->isGranted($user, $item)) {
            return true;
        }

        return match ($item->content_type) {
            ContentType::ARTICLE, ContentType::BLOG, ContentType::BLOG_POST, ContentType::CITY => $this->canManage($user, $this->catalog->find($item->parent_id)),
            // Whoever runs the host runs its events.
            ContentType::EVENT => $this->canManage($user, $this->catalog->find($item->metadata['organisationId'] ?? null)),
            default => false,
        };
    }

    /** Whether the member may start an article or blog under this subject. */
    public function canWriteFor(?User $user, ?Item $subject): bool
    {
        return $subject !== null && in_array($subject->content_type, ContentType::SUBJECTS, true)
            && $this->canManage($user, $subject);
    }

    /** States and cities are run by site admins. */
    public function canCreatePlaces(?User $user): bool
    {
        return $user?->is_admin === true;
    }

    /** Only a site admin publishes a new Market listing or organisation; a member's goes to review. */
    public function canPublishListings(?User $user): bool
    {
        return $user?->is_admin === true;
    }

    /** @return string[] */
    public function managerIds(Item $item): array
    {
        return $this->grants[$item->id] ??= DB::table('item_managers')->where('item_id', $item->id)
            ->pluck('user_id')->map(fn ($id) => (string) $id)->all();
    }

    public function grant(Item $item, User $user): void
    {
        DB::table('item_managers')->insertOrIgnore([
            'item_id' => $item->id, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        unset($this->grants[$item->id]);
    }

    public function revoke(Item $item, int $userId): void
    {
        DB::table('item_managers')->where('item_id', $item->id)->where('user_id', $userId)->delete();
        unset($this->grants[$item->id]);
    }

    /** Ids of the Items this member was made a manager of. @return string[] */
    public function managedItemIds(User $user): array
    {
        return DB::table('item_managers')->where('user_id', $user->id)->pluck('item_id')->all();
    }

    private function isGranted(User $user, Item $item): bool
    {
        return in_array((string) $user->id, $this->managerIds($item), true);
    }
}
