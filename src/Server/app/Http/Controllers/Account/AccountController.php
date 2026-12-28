<?php

namespace App\Http\Controllers\Account;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\User;
use App\Site\Access;
use App\Site\Catalog;
use App\Site\ContentType;
use App\Site\Editor;
use App\Site\PhotoForm;
use App\Site\Social;
use App\Site\Urls;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** /account: a member's own things, and their public profile. */
class AccountController extends Controller
{
    public function __construct(
        private readonly Catalog $catalog,
        private readonly Access $access,
        private readonly Urls $urls,
    ) {}

    public function dashboard(): View
    {
        $user = $this->user();
        $profile = $this->catalog->profileOf($user->id);
        $managedIds = $this->access->managedItemIds($user);

        $mine = Item::query()
            ->where(fn ($q) => $q->where('owner_id', (string) $user->id)->orWhereIn('id', $managedIds))
            ->whereIn('content_type', [ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::EVENT, ContentType::PARTNER, ContentType::STATE, ContentType::CITY])
            ->orderBy('content_type')->orderBy('title')->get();

        // What the member writes for: their own profile, and everything they manage.
        $subjects = collect([$profile])->filter()->concat($mine->whereIn('content_type', ContentType::SUBJECTS));
        if ($user->is_admin) {
            $subjects = $subjects->concat($this->catalog->states(publicOnly: false))->concat($this->catalog->cities(publicOnly: false))->unique('id');
        }
        $subjects = $subjects->values();
        $writing = Item::query()->whereIn('parent_id', $subjects->pluck('id'))
            ->whereIn('content_type', [ContentType::ARTICLE, ContentType::BLOG])
            ->orderBy('title')->get()->groupBy('parent_id');

        return view('account.dashboard', [
            'user' => $user,
            'profile' => $profile,
            'listings' => $mine->whereIn('content_type', [ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::EVENT])->values(),
            'partners' => $user->is_admin ? $this->catalog->partners(publicOnly: false) : $mine->where('content_type', ContentType::PARTNER)->values(),
            'subjects' => $subjects,
            'writing' => $writing,
            'places' => $user->is_admin ? null : $mine->whereIn('content_type', [ContentType::STATE, ContentType::CITY])->values(),
            'states' => $user->is_admin ? $this->catalog->states(publicOnly: false) : collect(),
            'cities' => $user->is_admin ? $this->catalog->cities(publicOnly: false)->groupBy('parent_id') : collect(),
            'review' => $user->is_admin ? $this->awaitingReview() : collect(),
            'urls' => $this->urls,
        ]);
    }

    public function editProfile(): View
    {
        return view('account.profile', ['user' => $this->user(), 'profile' => $this->catalog->profileOf($this->user()->id)]);
    }

    public function updateProfile(Request $request, Editor $editor, PhotoForm $photos): RedirectResponse
    {
        $user = $this->user();
        $profile = $this->catalog->profileOf($user->id);
        // Whoever already has a reserved username (the first admin is often "admin") keeps it.
        $reserved = array_diff(AuthController::RESERVED_USERNAMES, [$profile?->slug]);
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'not_in:'.implode(',', $reserved)],
            'summary' => ['nullable', 'string', 'max:300'],
            'content' => ['nullable', 'string', 'max:20000'],
            'public' => ['nullable', 'boolean'],
        ] + Social::rules() + PhotoForm::rules(ContentType::PROFILE), PhotoForm::messages() + ['username.regex' => 'Use lowercase letters and numbers, with hyphens between words.']);

        if ($editor->slugTaken(ContentType::PROFILE, $input['username'], null, $profile?->id)) {
            throw ValidationException::withMessages(['username' => 'That username is taken.']);
        }

        $values = [
            'title' => $input['name'],
            'slug' => $input['username'],
            'summary' => $input['summary'] ?? null,
            'content' => $input['content'] ?? null,
            'status' => $request->boolean('public') ? ItemStatus::Published : ItemStatus::Draft,
            'metadata' => array_filter(['social' => Social::fromForm($request)] + $photos->apply($request, ContentType::PROFILE, $profile?->metadata ?? []), fn ($v) => $v !== null && $v !== ''),
        ];
        $profile === null ? $editor->create(ContentType::PROFILE, $values, $user) : $editor->update($profile, $values, $user);
        $user->forceFill(['name' => $input['name']])->save();

        return redirect('/account/profile')->with('status', 'Saved your profile.');
    }

    /** A site admin makes a member a community ambassador, with the name to show, or stops that. */
    public function setAmbassador(Request $request, Editor $editor, string $id): RedirectResponse
    {
        abort_unless($this->user()->is_admin, 403);
        $profile = $this->catalog->find($id);
        abort_unless($profile?->content_type === ContentType::PROFILE, 404);
        $input = $request->validate(['ambassador' => ['required', 'boolean'], 'display_name' => ['nullable', 'string', 'max:100']]);

        $isOne = (bool) $input['ambassador'];
        $metadata = [...$profile->metadata, 'ambassador' => $isOne, 'displayName' => $isOne ? ($input['display_name'] ?? null) : null];
        $editor->setStatus($profile, $profile->status, $this->user(), $metadata);

        return back()->with('status', $isOne ? "{$profile->slug} is a community ambassador." : "{$profile->slug} is no longer an ambassador.");
    }

    /** Members' listings and organisations that a site admin has not approved yet. */
    private function awaitingReview()
    {
        return Item::query()->whereIn('content_type', ItemController::REVIEWED)
            ->where('status', ItemStatus::Draft->value)
            ->where(fn ($q) => $q->whereNull('metadata->approved')->orWhere('metadata->approved', false))
            ->orderBy('created_at')->get();
    }

    private function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
