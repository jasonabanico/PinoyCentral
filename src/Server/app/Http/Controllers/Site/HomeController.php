<?php

namespace App\Http\Controllers\Site;

use App\Site\ContentType;
use App\Site\Market;
use Illuminate\View\View;

class HomeController extends SiteController
{
    public function index(Market $market): View
    {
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
