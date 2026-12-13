<?php

namespace App\Http\Controllers\Site;

use App\Search\SearchDocument;
use App\Search\SearchIndex;
use App\Search\SearchRequest;
use App\Site\ContentType;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /search?q=: everything public on the site, through RegalCms Search. */
class SearchController extends SiteController
{
    public const TYPES = [ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::ARTICLE, ContentType::BLOG_POST, ContentType::BLOG, ContentType::EVENT, ContentType::PARTNER, ContentType::CITY, ContentType::STATE];

    public function __invoke(Request $request, SearchIndex $index): View
    {
        $query = mb_substr(trim((string) $request->query('q')), 0, 100);
        $results = collect();
        if ($query !== '') {
            $ids = $index->search(new SearchRequest(siteKey: config('search.site_key'), text: $query, contentTypes: self::TYPES, take: 50))
                ->items->map(fn (SearchDocument $d) => $d->item_id);
            $items = $this->catalog->findMany($ids);
            $results = $this->onlyVisible($ids->map(fn ($id) => $items->get($id))->filter()->values())
                ->map(fn ($item) => ['item' => $item, 'url' => $this->urls->for($item)])
                ->filter(fn ($r) => $r['url'] !== null)->values();
        }

        return view('site.search', ['query' => $query, 'results' => $results]);
    }
}
