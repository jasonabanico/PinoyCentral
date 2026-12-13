<?php

namespace App\Http\Controllers\Site;

use App\Models\Item;
use App\Site\ContentType;
use App\Site\Market;
use App\Site\Places;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** States: /states, /states/vic and its articles. Cities are in CityController. */
class PlaceController extends SiteController
{
    public function states(Places $places): View|RedirectResponse
    {
        if (($single = $places->collapseHome($this->viewer())) !== null) {
            return redirect($single);
        }

        $states = $this->onlyVisible($this->catalog->states());
        $cities = $this->onlyVisible($this->catalog->cities())->groupBy('parent_id');

        return view('site.places.states', ['states' => $states, 'cities' => $cities]);
    }

    public function state(Request $request, Market $market, Places $places, string $state): View|RedirectResponse
    {
        $state = $this->findState($state);
        // One city: go to it, unless a tab of the state itself (its articles or blogs) was asked for.
        if (! $request->has('tab') && ($single = $places->collapseState($this->viewer(), $state)) !== null) {
            return redirect($single);
        }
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

    private function findState(string $slug): Item
    {
        return $this->visible($this->catalog->state($slug), ContentType::STATE);
    }
}
