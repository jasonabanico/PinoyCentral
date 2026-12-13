<?php

namespace App\Http\Controllers\Site;

use App\Models\Item;
use App\Site\ContentType;
use App\Site\Places;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** The list of states, and a state's articles. State and city pages are in ChannelController. */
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
