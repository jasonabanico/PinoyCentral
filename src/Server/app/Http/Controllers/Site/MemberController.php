<?php

namespace App\Http\Controllers\Site;

use App\Models\Item;
use App\Site\Catalog;
use App\Site\ContentType;
use App\Site\Members;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Members' public profiles: /users, /users/{username} and their articles. The username is the profile's slug. */
class MemberController extends SiteController
{
    public function index(): View
    {
        return view('site.members.index', [
            'members' => $this->onlyVisible($this->catalog->query(ContentType::PROFILE)->orderBy('slug')->get()),
        ]);
    }

    public function ambassadors(): View
    {
        return view('site.members.ambassadors', ['ambassadors' => $this->onlyVisible($this->catalog->ambassadors())]);
    }

    public function show(Request $request, string $username): View
    {
        $profile = $this->find($username);

        return view('site.members.show', [
            'profile' => $profile,
            'businesses' => $this->onlyVisible($this->catalog->query(ContentType::BUSINESS)->where('owner_id', $profile->owner_id)->orderBy('title')->get()),
            'events' => $this->eventsOf($profile),
            'stories' => Members::isAmbassador($profile) ? $this->storiesBy($profile) : collect(),
            'isAdmin' => $this->viewer()?->is_admin === true,
            'sections' => $this->sections($request, $profile, 'About'),
            'canEdit' => $this->access->canManage($this->viewer(), $profile),
        ]);
    }

    public function article(string $username, string $article): View
    {
        $profile = $this->find($username);

        return $this->showArticle($profile, $article, [['Members', '/users'], [Members::name($profile), $this->urls->for($profile)]]);
    }

    /** What an ambassador has written anywhere on the site, newest first. */
    private function storiesBy(Item $profile): Collection
    {
        $stories = Catalog::onlyPublic(Item::query())->where('owner_id', $profile->owner_id)
            ->whereIn('content_type', [ContentType::ARTICLE, ContentType::BLOG_POST])
            ->orderByDesc('published_at')->take(24)->get();
        $this->catalog->findMany($stories->pluck('parent_id'));

        return $this->onlyVisible($stories)->filter(fn (Item $s) => $this->urls->for($s) !== null)->take(8)->values();
    }

    private function find(string $username): Item
    {
        return $this->visible($this->catalog->bySlug(ContentType::PROFILE, mb_strtolower($username)), ContentType::PROFILE);
    }
}
