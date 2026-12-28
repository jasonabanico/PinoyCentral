<?php

namespace App\Http\Controllers\Account;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\User;
use App\Site\Access;
use App\Site\Calendar;
use App\Site\Catalog;
use App\Site\Categories;
use App\Site\ContentType;
use App\Site\Editor;
use App\Site\Members;
use App\Site\PartnerType;
use App\Site\PhotoForm;
use App\Site\Social;
use App\Site\Stats;
use App\Site\Urls;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The member area's editor for every content type (the public site is read-only, as in LocalHubs).
 *
 *   state, city                site admins
 *   business, organisation     any member; a site admin approves it before it is public
 *   article, blog              whoever manages what it belongs to (their own profile, or a state, city,
 *                              business or organisation they were made a manager of)
 *   blog-post                  whoever manages the blog
 *   event                      any member, under a city; a site admin approves it before it is public. Once it is approved,
 *                              only a site admin links it to a host, supplier or ambassador that the editor does not manage
 *   partner                    site admins (and the managers they add, for the landing page)
 */
class ItemController extends Controller
{
    public const TYPES = [ContentType::STATE, ContentType::CITY, ContentType::BUSINESS, ContentType::ORGANISATION,
        ContentType::ARTICLE, ContentType::BLOG, ContentType::BLOG_POST, ContentType::EVENT, ContentType::PARTNER];

    /** Types a member lists and an admin approves. */
    public const REVIEWED = [ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::EVENT];

    /** Types with contact details. */
    public const LISTINGS = [ContentType::BUSINESS, ContentType::ORGANISATION];

    /** Types that can move to another city. */
    public const MOVABLE = [ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::EVENT];

    public function __construct(
        private readonly Catalog $catalog,
        private readonly Access $access,
        private readonly Editor $editor,
        private readonly Urls $urls,
        private readonly PhotoForm $photos,
    ) {}

    public function create(Request $request, string $type): View|RedirectResponse
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        // Your own articles and blogs hang from your profile, so make that first.
        if (in_array($type, [ContentType::ARTICLE, ContentType::BLOG], true) && blank($request->query('parent'))
            && $this->catalog->profileOf($this->user()->id) === null) {
            return redirect('/account/profile')->with('status', 'Set up your profile first. Your articles and blogs appear on it.');
        }
        $parent = $this->parentFor($request, $type, $request->query('parent'));

        return $this->form($type, null, $parent);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        $parent = $this->parentFor($request, $type, $request->input('parent_id'));
        $values = $this->validated($request, $type, null, $parent);
        $user = $this->user();

        if (in_array($type, self::REVIEWED, true)) {
            $approved = $this->access->canPublishListings($user);
            $values['metadata']['approved'] = $approved;
            $values['status'] = $approved ? $values['status'] : ItemStatus::Draft;
        }

        $item = $this->editor->create($type, $values, $user);

        return redirect("/account/items/{$item->id}/edit")->with('status', $this->savedMessage($item, created: true));
    }

    public function edit(string $id): View
    {
        $item = $this->manageable($id);

        return $this->form($item->content_type, $item, $this->catalog->find($item->parent_id));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $item = $this->manageable($id);
        $type = $item->content_type;
        $parent = $this->movableParent($request, $item);
        $values = $this->validated($request, $type, $item, $parent);

        if (in_array($type, self::REVIEWED, true)) {
            $approved = ($item->metadata['approved'] ?? false) === true;
            $values['metadata']['approved'] = $approved;
            if (! $approved) {
                $values['status'] = ItemStatus::Draft;
            }
        }

        $item = $this->editor->update($item, $values, $this->user());

        return redirect("/account/items/{$item->id}/edit")->with('status', $this->savedMessage($item, created: false));
    }

    public function destroy(string $id): RedirectResponse
    {
        $item = $this->manageable($id);
        if (in_array($item->content_type, [ContentType::STATE, ContentType::CITY, ContentType::PARTNER], true)) {
            abort_unless($this->access->canCreatePlaces($this->user()), 403);
        }
        if ($this->editor->hasChildren($item)) {
            return back()->withErrors(['delete' => 'Remove or move what is filed under this first (its cities, listings, articles, blogs or posts).']);
        }
        $this->editor->delete($item);

        return redirect('/account')->with('status', "Deleted \"{$item->title}\".");
    }

    /** A site admin approves a member's listing or organisation, which makes it public. */
    public function approve(string $id): RedirectResponse
    {
        abort_unless($this->access->canPublishListings($this->user()), 403);
        $item = $this->catalog->find($id) ?? abort(404);
        abort_unless(in_array($item->content_type, self::REVIEWED, true), 404);
        $this->editor->setStatus($item, ItemStatus::Published, $this->user(), ['approved' => true]);

        return back()->with('status', "Approved \"{$item->title}\". It is now on the site.");
    }

    public function addManager(Request $request, string $id): RedirectResponse
    {
        $item = $this->manageable($id);
        $input = $request->validate(['email' => ['required', 'email']]);
        $member = User::query()->where('email', $input['email'])->first();
        if ($member === null) {
            throw ValidationException::withMessages(['email' => 'No member has that email address. Ask them to join first.']);
        }
        $this->access->grant($item, $member);

        return back()->with('status', "{$member->name} can now manage \"{$item->title}\".");
    }

    public function removeManager(string $id, int $userId): RedirectResponse
    {
        $item = $this->manageable($id);
        $this->access->revoke($item, $userId);

        return back()->with('status', 'Removed the manager.');
    }

    private function form(string $type, ?Item $item, ?Item $parent): View
    {
        $user = $this->user();

        return view('account.items.form', [
            'type' => $type,
            'item' => $item,
            'parent' => $parent,
            'url' => $item === null ? null : $this->urls->for($item),
            'states' => $this->catalog->states(publicOnly: false),
            'cities' => $this->catalog->cities(publicOnly: false),
            'organisations' => $this->selectable(ContentType::ORGANISATION, $item),
            'businesses' => $type === ContentType::EVENT ? $this->selectable(ContentType::BUSINESS, $item) : collect(),
            'ambassadors' => $type === ContentType::EVENT ? $this->selectable(ContentType::PROFILE, $item) : collect(),
            'categoryGroups' => Categories::grouped(),
            'isAdmin' => $user->is_admin,
            'reviewed' => in_array($type, self::REVIEWED, true),
            'approved' => ($item?->metadata['approved'] ?? false) === true,
            'managers' => $item === null ? collect() : User::query()->whereIn('id', $this->access->managerIds($item))->orderBy('name')->get(),
            'canManageManagers' => $item !== null && in_array($type, [ContentType::STATE, ContentType::CITY, ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::BLOG, ContentType::PARTNER, ContentType::EVENT], true),
            'stats' => $item === null ? null : app(Stats::class)->totals(30, $item->id),
            'children' => $item === null ? collect() : $this->childrenOf($item),
        ]);
    }

    /** What a manager reaches from an Item's edit page: its articles, blogs or posts. */
    private function childrenOf(Item $item): Collection
    {
        return Item::query()->where('parent_id', $item->id)
            ->whereIn('content_type', [ContentType::ARTICLE, ContentType::BLOG, ContentType::BLOG_POST])
            ->orderBy('content_type')->orderBy('sort_order')->orderByDesc('created_at')->get();
    }

    /** The parent a new Item goes under, checked against who may add there. */
    private function parentFor(Request $request, string $type, mixed $parentId): ?Item
    {
        $user = $this->user();
        $parent = is_string($parentId) && $parentId !== '' ? $this->catalog->find($parentId) : null;

        switch ($type) {
            case ContentType::STATE:
                abort_unless($this->access->canCreatePlaces($user), 403);

                return null;
            case ContentType::CITY:
                abort_unless($this->access->canCreatePlaces($user), 403);

                return $parent?->content_type === ContentType::STATE ? $parent : null;
            case ContentType::BUSINESS:
            case ContentType::ORGANISATION:
            case ContentType::EVENT:
                return $parent?->content_type === ContentType::CITY ? $parent : null;
            case ContentType::PARTNER:
                abort_unless($this->access->canCreatePlaces($user), 403);

                return null;
            case ContentType::ARTICLE:
            case ContentType::BLOG:
                $parent ??= $this->catalog->profileOf($user->id);
                abort_unless($this->access->canWriteFor($user, $parent), 403);
                abort_if($type === ContentType::BLOG && $parent->content_type === ContentType::EVENT, 404);

                return $parent;
            case ContentType::BLOG_POST:
                abort_unless($parent?->content_type === ContentType::BLOG && $this->access->canManage($user, $parent), 403);

                return $parent;
        }
        abort(404);
    }

    /** A city, listing or organisation can move to another place; everything else stays under its parent. */
    private function movableParent(Request $request, Item $item): ?Item
    {
        $current = $this->catalog->find($item->parent_id);
        if (! in_array($item->content_type, self::MOVABLE, true)) {
            return $current;
        }
        $id = $request->input('parent_id');

        return is_string($id) && $id !== '' ? $this->catalog->find($id) : null;
    }

    private function validated(Request $request, string $type, ?Item $item, ?Item $parent): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:80', 'regex:'.Item::SLUG_PATTERN],
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string', 'max:100000'],
            'publish' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:-1000', 'max:1000'],
            'tags' => ['nullable', 'string', 'max:500'],
        ];
        $messages = ['slug.regex' => 'Use lowercase letters and numbers, with hyphens between words.'];

        if ($type === ContentType::STATE) {
            $rules['code'] = ['required', 'string', 'max:10', 'regex:/^[A-Za-z]+$/'];
        }
        if (in_array($type, [ContentType::CITY, ContentType::BUSINESS, ContentType::EVENT], true)) {
            $rules['parent_id'] = ['required', Rule::exists('items', 'id')->where('content_type', $type === ContentType::CITY ? ContentType::STATE : ContentType::CITY)];
        }
        if ($type === ContentType::ORGANISATION) {
            $rules['parent_id'] = ['nullable', Rule::exists('items', 'id')->where('content_type', ContentType::CITY)];
        }
        if (in_array($type, self::LISTINGS, true)) {
            $rules += [
                'contact_email' => ['nullable', 'email', 'max:255'],
                'contact_phone' => ['nullable', 'string', 'max:40'],
                'website' => ['nullable', 'url:http,https', 'max:255'],
                'address' => ['nullable', 'string', 'max:255'],
            ] + Social::rules();
        }
        if ($type === ContentType::BUSINESS) {
            $rules += [
                'categories' => ['required', 'array', 'min:1', 'max:'.Categories::MAX_PER_LISTING],
                'categories.*' => ['string', Rule::in(array_keys(Categories::all()))],
                'organisation_ids' => ['nullable', 'array', 'max:5'],
                'organisation_ids.*' => ['string', Rule::exists('items', 'id')->where('content_type', ContentType::ORGANISATION)],
                'featured_until' => ['nullable', 'date'],
            ];
            $messages['categories.required'] = 'Choose at least one category.';
            $messages['categories.max'] = 'Choose at most '.Categories::MAX_PER_LISTING.' categories.';
        }

        if ($type === ContentType::EVENT) {
            $rules += [
                'starts_at' => ['required', 'date'],
                'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
                'venue' => ['nullable', 'string', 'max:200'],
                'address' => ['nullable', 'string', 'max:255'],
                'website' => ['nullable', 'url:http,https', 'max:500'],
                'price' => ['nullable', 'string', 'max:100'],
                'organisation_id' => ['nullable', 'string', Rule::in([...$this->selectable(ContentType::ORGANISATION, $item)->pluck('id'), ...$this->selectable(ContentType::BUSINESS, $item)->pluck('id')])],
                'supplier_ids' => ['nullable', 'array', 'max:50'],
                'supplier_ids.*' => ['string', Rule::in($this->selectable(ContentType::BUSINESS, $item)->pluck('id'))],
                'ambassador_ids' => ['nullable', 'array', 'max:20'],
                'ambassador_ids.*' => ['string', Rule::in($this->selectable(ContentType::PROFILE, $item)->pluck('id'))],
                'program' => ['nullable', 'string', 'max:10000'],
                'report' => ['nullable', 'string', 'max:100000'],
                'co_branded' => ['nullable', 'boolean'],
            ];
            $messages['starts_at.required'] = 'When does it start?';
            $messages['ends_at.after_or_equal'] = 'It has to end after it starts.';
        }
        if ($type === ContentType::PARTNER) {
            $rules += [
                'website' => ['nullable', 'url:http,https', 'max:255'],
                'partner_type' => ['required', Rule::in(array_keys(PartnerType::LABELS))],
                'city_ids' => ['nullable', 'array'],
                'city_ids.*' => ['string', Rule::exists('items', 'id')->where('content_type', ContentType::CITY)],
            ];
        }

        $input = $request->validate($rules + PhotoForm::rules($type), $messages + PhotoForm::messages());

        // Re-read the parent the form chose (a city or a listing's city may change).
        if (array_key_exists('parent_id', $input)) {
            $parent = $input['parent_id'] === null ? null : $this->catalog->find($input['parent_id']);
        }

        $parentId = $parent?->id;
        $wanted = $input['slug'] ?? null;
        if ($wanted !== null && $wanted !== '' && $this->editor->slugTaken($type, $wanted, $parentId, $item?->id)) {
            throw ValidationException::withMessages(['slug' => 'That address is already used. Choose another.']);
        }
        $slug = ($wanted === null || $wanted === '') && $item?->slug !== null
            ? $item->slug
            : $this->editor->freeSlug($type, $wanted, $input['title'], $parentId, $item?->id);

        $metadata = $item?->metadata ?? [];
        if ($type === ContentType::STATE) {
            $metadata['code'] = strtoupper($input['code']);
        }
        if (in_array($type, self::LISTINGS, true)) {
            $metadata['contactEmail'] = $input['contact_email'] ?? null;
            $metadata['contactPhone'] = $input['contact_phone'] ?? null;
            $metadata['website'] = $input['website'] ?? null;
            $metadata['address'] = $input['address'] ?? null;
            $metadata['social'] = Social::fromForm($request);
        }
        if ($type === ContentType::BUSINESS) {
            $metadata['categories'] = array_values(array_unique($input['categories']));
            $metadata['organisationIds'] = array_values(array_unique($input['organisation_ids'] ?? []));
            // Featuring is a site admin's call (a paid or promoted listing).
            if ($this->user()->is_admin) {
                $metadata['featuredUntil'] = filled($input['featured_until'] ?? null) ? date('Y-m-d', strtotime($input['featured_until'])) : null;
            }
        }
        if ($type === ContentType::EVENT) {
            $metadata['startsAt'] = date(Calendar::FORMAT, strtotime($input['starts_at']));
            $metadata['endsAt'] = filled($input['ends_at'] ?? null) ? date(Calendar::FORMAT, strtotime($input['ends_at'])) : null;
            foreach (['venue' => 'venue', 'address' => 'address', 'website' => 'website', 'price' => 'price', 'organisation_id' => 'organisationId', 'program' => 'program', 'report' => 'report'] as $field => $key) {
                $metadata[$key] = $input[$field] ?? null;
            }
            foreach (['supplier_ids' => 'supplierIds', 'ambassador_ids' => 'ambassadorIds'] as $field => $key) {
                $metadata[$key] = array_values(array_unique($input[$field] ?? [])) ?: null;
            }
            $this->checkNamed($item, $metadata);
            // The Pinoy Central mark is a site admin's to give.
            if ($this->user()->is_admin) {
                $metadata['coBranded'] = $request->boolean('co_branded') ?: null;
            }
        }
        if ($type === ContentType::PARTNER) {
            $metadata['website'] = $input['website'] ?? null;
            $metadata['cityIds'] = array_values(array_unique($input['city_ids'] ?? []));
            $metadata['partnerType'] = $input['partner_type'];
        }
        $metadata = $this->photos->apply($request, $type, $metadata);
        $metadata = array_filter($metadata, fn ($v) => $v !== null && $v !== '');

        $values = [
            'title' => trim($input['title']),
            'slug' => $slug,
            'summary' => $input['summary'] ?? null,
            'content' => $input['content'] ?? null,
            'status' => $request->boolean('publish') ? ItemStatus::Published : ItemStatus::Draft,
            'sort_order' => (int) ($input['sort_order'] ?? 0),
            'metadata' => $metadata,
            'tags' => array_values(array_filter(array_map('trim', explode(',', (string) ($input['tags'] ?? ''))))),
        ];
        if ($item === null || in_array($type, self::MOVABLE, true)) {
            $values['parent_id'] = $parentId;
        }

        return $values;
    }

    /** What a form offers to link to: what the public sees, what the member runs, and what the Item already names. */
    private function selectable(string $type, ?Item $item): Collection
    {
        $user = $this->user();
        $m = $item?->metadata ?? [];
        $named = array_filter([$m['organisationId'] ?? null, ...($m['organisationIds'] ?? []), ...($m['supplierIds'] ?? []), ...($m['ambassadorIds'] ?? [])]);
        $query = $this->catalog->query($type, publicOnly: false)->where(function ($q) use ($type, $user, $named) {
            $q->where(function ($q) use ($type) {
                Catalog::onlyPublic($q);
                if ($type === ContentType::PROFILE) {
                    $q->where('metadata->ambassador', true);
                }
            })->orWhereIn('id', $named);
            if ($type !== ContentType::PROFILE) {
                $q->orWhere('owner_id', (string) $user->id)->orWhereIn('id', $this->access->managedItemIds($user));
            }
        });

        return $query->orderBy('title')->get();
    }

    /**
     * An approved event is already public, so nobody would check a host, supplier or ambassador added to it
     * now. A member may add only the ones they run; a site admin adds the rest.
     */
    private function checkNamed(?Item $item, array $metadata): void
    {
        if ($this->user()->is_admin || ($item?->metadata['approved'] ?? false) !== true) {
            return;
        }
        foreach (['organisationId' => 'organisation_id', 'supplierIds' => 'supplier_ids', 'ambassadorIds' => 'ambassador_ids'] as $key => $field) {
            foreach (array_diff((array) ($metadata[$key] ?? []), (array) ($item->metadata[$key] ?? [])) as $id) {
                $added = $this->catalog->find($id);
                if (! $this->access->canManage($this->user(), $added)) {
                    $name = $added?->content_type === ContentType::PROFILE ? Members::name($added) : $added?->title;
                    throw ValidationException::withMessages([$field => "This event is already on the site, so ask a site admin to add {$name}."]);
                }
            }
        }
    }

    private function manageable(string $id): Item
    {
        $item = $this->catalog->find($id);
        abort_if($item === null || ! in_array($item->content_type, self::TYPES, true), 404);
        abort_unless($this->access->canManage($this->user(), $item), 403);

        return $item;
    }

    private function savedMessage(Item $item, bool $created): string
    {
        $verb = $created ? 'Created' : 'Saved';
        if (in_array($item->content_type, self::REVIEWED, true) && ($item->metadata['approved'] ?? false) !== true) {
            return "{$verb} \"{$item->title}\". A site admin will review it before it shows on Pinoy Central.";
        }

        return $item->status === ItemStatus::Published
            ? "{$verb} \"{$item->title}\". It is live on the site."
            : "{$verb} \"{$item->title}\" as a draft. Only you and its managers can see it.";
    }

    private function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
