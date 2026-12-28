<?php

namespace App\Http\Controllers\Site;

use App\Models\Item;
use App\Site\ContentType;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Organisations: /organisations, /organisations/{slug} and their articles. */
class OrganisationController extends SiteController
{
    public function index(): View
    {
        $organisations = $this->onlyVisible($this->catalog->query(ContentType::ORGANISATION)->orderBy('title')->get());
        $this->catalog->findMany($organisations->pluck('parent_id'));

        return view('site.organisations.index', ['organisations' => $organisations]);
    }

    public function show(Request $request, string $organisation): View
    {
        $organisation = $this->find($organisation);
        $city = $this->catalog->find($organisation->parent_id);
        $members = $this->onlyVisible($this->catalog->query(ContentType::BUSINESS)
            ->whereJsonContains('metadata->organisationIds', $organisation->id)->orderBy('title')->get());

        return view('site.organisations.show', [
            'organisation' => $organisation,
            'city' => $city !== null && $this->access->canView($this->viewer(), $city) ? $city : null,
            'members' => $members,
            'events' => $this->eventsOf($organisation),
            'sections' => $this->sections($request, $organisation, 'About'),
            'canEdit' => $this->access->canManage($this->viewer(), $organisation),
        ]);
    }

    public function article(string $organisation, string $article): View
    {
        $organisation = $this->find($organisation);

        return $this->showArticle($organisation, $article, [
            ['Organisations', '/organisations'],
            [$organisation->title, $this->urls->for($organisation)],
        ]);
    }

    private function find(string $slug): Item
    {
        return $this->visible($this->catalog->bySlug(ContentType::ORGANISATION, mb_strtolower($slug)), ContentType::ORGANISATION);
    }
}
