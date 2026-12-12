<?php

namespace App\Http\Controllers\Site;

use App\Models\Item;
use App\Site\ContentType;
use Illuminate\Http\Request;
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

    public function show(Request $request, string $username): View
    {
        $profile = $this->find($username);

        return view('site.members.show', [
            'profile' => $profile,
            'businesses' => $this->onlyVisible($this->catalog->query(ContentType::BUSINESS)->where('owner_id', $profile->owner_id)->orderBy('title')->get()),
            'sections' => $this->sections($request, $profile, 'About'),
            'canEdit' => $this->access->canManage($this->viewer(), $profile),
        ]);
    }

    public function article(string $username, string $article): View
    {
        $profile = $this->find($username);

        return $this->showArticle($profile, $article, [['Members', '/users'], [$profile->slug, $this->urls->for($profile)]]);
    }

    private function find(string $username): Item
    {
        return $this->visible($this->catalog->bySlug(ContentType::PROFILE, mb_strtolower($username)), ContentType::PROFILE);
    }
}
