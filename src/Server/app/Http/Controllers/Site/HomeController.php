<?php

namespace App\Http\Controllers\Site;

use App\Site\ContentType;
use App\Site\Market;
use App\Site\Places;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HomeController extends SiteController
{
    public function index(Market $market, Places $places): View|RedirectResponse
    {
        // As in LocalHubs: with only one state (and city), the home page is that place.
        if (($single = $places->collapseHome($this->viewer())) !== null) {
            return redirect($single);
        }

        $featured = $market->featured(6);
        $cities = $this->onlyVisible($this->catalog->cities());
        $posts = $this->onlyVisible($this->catalog->latestPosts(12))->take(3);

        return view('site.home', [
            'featured' => $featured,
            'states' => $this->onlyVisible($this->catalog->states()),
            'cities' => $cities,
            'posts' => $posts,
            'blogs' => $this->catalog->findMany($posts->pluck('parent_id')),
            'organisations' => $this->onlyVisible($this->catalog->query(ContentType::ORGANISATION)->latest('published_at')->take(4)->get()),
        ]);
    }
}
