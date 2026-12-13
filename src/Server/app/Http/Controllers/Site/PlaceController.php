<?php

namespace App\Http\Controllers\Site;

use App\Models\Item;
use App\Site\ContentType;
use App\Site\Market;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** States and cities: /states, /states/vic, /cities/vic/melbourne and their articles. */
class PlaceController extends SiteController
{
    public function states(): View
    {
        $states = $this->onlyVisible($this->catalog->states());
        $cities = $this->onlyVisible($this->catalog->cities())->groupBy('parent_id');

        return view('site.places.states', ['states' => $states, 'cities' => $cities]);
    }

    public function state(Request $request, Market $market, string $state): View
    {
        $state = $this->findState($state);
        $market = $market->browse($state);

        return view('site.places.state', [
            'state' => $state,
            'cities' => $this->onlyVisible($this->catalog->cities($state)),
            'market' => $market,
            'organisations' => $this->onlyVisible($this->catalog->organisationsIn($state)),
            'sections' => $this->sections($request, $state, 'Overview'),
            'canEdit' => $this->access->canManage($this->viewer(), $state),
        ]);
    }

    public function stateArticle(string $state, string $article): View
    {
        $state = $this->findState($state);

        return $this->showArticle($state, $article, [[$state->title, $this->urls->for($state)]]);
    }

    public function city(Request $request, Market $market, string $state, string $city): View
    {
        [$state, $city] = $this->findCity($state, $city);
        $category = $request->query('category');
        $results = $market->browse($city, $request->query('q'), is_string($category) ? $category : null);

        return view('site.places.city', [
            'state' => $state,
            'city' => $city,
            'market' => $results,
            'query' => trim((string) $request->query('q')),
            'category' => is_string($category) ? $category : null,
            'organisations' => $this->onlyVisible($this->catalog->organisationsIn($city)),
            'sections' => $this->sections($request, $city, 'Market'),
            'canEdit' => $this->access->canManage($this->viewer(), $city),
        ]);
    }

    public function cityArticle(string $state, string $city, string $article): View
    {
        [$state, $city] = $this->findCity($state, $city);

        return $this->showArticle($city, $article, [
            [$state->title, $this->urls->for($state)],
            [$city->title, $this->urls->for($city)],
        ]);
    }

    private function findState(string $slug): Item
    {
        return $this->visible($this->catalog->state($slug), ContentType::STATE);
    }

    /** @return array{0: Item, 1: Item} */
    private function findCity(string $stateSlug, string $citySlug): array
    {
        $state = $this->findState($stateSlug);

        return [$state, $this->visible($this->catalog->city($state, $citySlug), ContentType::CITY)];
    }
}
