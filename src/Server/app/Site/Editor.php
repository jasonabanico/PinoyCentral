<?php

namespace App\Site;

use App\Enums\ItemStatus;
use App\Enums\ItemVisibility;
use App\Models\Item;
use App\Models\User;
use App\Search\ItemSearchSync;
use App\Services\ItemService;
use Illuminate\Support\Str;

/**
 * Saves Items from the member area through RegalCms' ItemService, so the search index follows. It
 * files each Item where ContentType says (parent, ancestors, a slug unique in its scope) and keeps the
 * ancestors of everything below an Item right when its parent changes.
 */
class Editor
{
    public function __construct(private readonly ItemService $items, private readonly Catalog $catalog, private readonly Photos $photos) {}

    /** Where a type's slug must be unique: among all of its type, or among its parent's children. */
    public static function slugScopedToParent(string $type): bool
    {
        return in_array($type, [ContentType::CITY, ContentType::BUSINESS, ContentType::ARTICLE, ContentType::BLOG_POST, ContentType::EVENT], true);
    }

    /** A free slug: the one asked for, or one made from the title, with -2, -3 ... added if taken. */
    public function freeSlug(string $type, ?string $wanted, string $title, ?string $parentId, ?string $exceptId = null): string
    {
        $base = Str::slug($wanted !== null && $wanted !== '' ? $wanted : $title) ?: 'item';
        $base = mb_substr($base, 0, 80);
        $slug = $base;
        for ($n = 2; $this->slugTaken($type, $slug, $parentId, $exceptId); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }

    public function slugTaken(string $type, string $slug, ?string $parentId, ?string $exceptId = null): bool
    {
        // A state's or city's channels live at the addresses its articles would use.
        if ($type === ContentType::ARTICLE && in_array($slug, PlaceChannel::RESERVED, true)
            && in_array($this->catalog->find($parentId)?->content_type, [ContentType::STATE, ContentType::CITY], true)) {
            return true;
        }

        return Item::query()
            ->where('content_type', $type)
            ->where('slug', $slug)
            ->when(self::slugScopedToParent($type), fn ($q) => $q->where('parent_id', $parentId))
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    /**
     * @param  array{title:string, slug:string, summary?:?string, content?:?string, parent_id?:?string, status?:ItemStatus,
     *     sort_order?:int, metadata?:array, tags?:array}  $values
     */
    public function create(string $type, array $values, User $owner): Item
    {
        $parentId = $values['parent_id'] ?? null;
        $item = Item::build([
            'owner_id' => (string) $owner->id,
            'content_type' => $type,
            'title' => $values['title'],
            'summary' => $values['summary'] ?? null,
            'content' => $values['content'] ?? null,
            'status' => $values['status'] ?? ItemStatus::Draft,
            'visibility' => ItemVisibility::Public,
            'slug' => $values['slug'],
            'parent_id' => $parentId,
            'ancestor_ids' => $this->ancestorsBelow($parentId),
            'sort_order' => $values['sort_order'] ?? 0,
            'metadata' => $values['metadata'] ?? [],
            'tags' => $values['tags'] ?? [],
            'created_by' => (string) $owner->id,
        ]);

        return $this->catalog->remember($this->items->addItem($item));
    }

    /** @param  array  $values  As for create; parent_id and metadata are replaced when given. */
    public function update(Item $item, array $values, User $by): Item
    {
        $parentChanged = array_key_exists('parent_id', $values) && $values['parent_id'] !== $item->parent_id;
        $metadataBefore = $item->metadata;
        $slugChanged = isset($values['slug']) && $values['slug'] !== $item->slug;
        if ($parentChanged) {
            // ItemService leaves a null parent alone, so a cleared parent is set here.
            $item->parent_id = $values['parent_id'];
            $item->ancestor_ids = $this->ancestorsBelow($values['parent_id']);
            $item->save();
        }

        $updated = $this->items->updateItem($item->id, [
            'title' => $values['title'],
            'summary' => $values['summary'] ?? null,
            'content' => $values['content'] ?? null,
            'slug' => $values['slug'] ?? null,
            'status' => $values['status'] ?? null,
            'sort_order' => $values['sort_order'] ?? null,
            'metadata' => $values['metadata'] ?? null,
            'tags' => $values['tags'] ?? null,
        ], (string) $by->id);
        $this->catalog->forget($item->id);
        $this->catalog->remember($updated);
        $this->photos->deleteUnused($metadataBefore, $updated->metadata);

        if ($parentChanged || $slugChanged) {
            $this->refreshBelow($updated);
        }

        return $updated;
    }

    public function setStatus(Item $item, ItemStatus $status, User $by, array $metadata = []): Item
    {
        return $this->update($item, [
            'title' => $item->title, 'summary' => $item->summary, 'content' => $item->content,
            'status' => $status, 'metadata' => [...$item->metadata, ...$metadata],
        ], $by);
    }

    public function delete(Item $item): void
    {
        $this->items->deleteItem($item->id);
        $this->catalog->forget($item->id);
        $this->photos->deleteUnused($item->metadata);
    }

    public function hasChildren(Item $item): bool
    {
        return Item::query()->where('parent_id', $item->id)->exists();
    }

    /** @return string[] The ancestors an Item gets when it is put under this parent. */
    public function ancestorsBelow(?string $parentId): array
    {
        $parent = $this->catalog->find($parentId);

        return $parent === null ? [] : [...$parent->ancestor_ids, $parent->id];
    }

    /**
     * Puts the right ancestors on everything below an Item and re-indexes it, since search rows carry
     * addresses and the place filters.
     */
    private function refreshBelow(Item $item): void
    {
        foreach (Item::query()->where('parent_id', $item->id)->get() as $child) {
            $child->ancestor_ids = [...$item->ancestor_ids, $item->id];
            $child->save();
            $this->catalog->remember($child);
            app(ItemSearchSync::class)->sync($child);
            $this->refreshBelow($child);
        }
    }
}
