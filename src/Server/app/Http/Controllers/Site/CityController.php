<?php

namespace App\Http\Controllers\Site;

use App\Models\Item;
use App\Site\Calendar;
use App\Site\CityChannel;
use App\Site\ContentType;
use App\Site\Market;
use App\Site\Places;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A city and its channels, each at its own address:
 *
 *   /cities/vic/melbourne                          Marketplace (the business directory)
 *   /cities/vic/melbourne/blogs                    the city's blogs and articles
 *   /cities/vic/melbourne/communities              its organisations
 *   /cities/vic/melbourne/whats-happening          its events calendar   (/whats-happening/{event})
 *   /cities/vic/melbourne/partners                 its partners, who have landing pages at /partners/{slug}
 *   /cities/vic/melbourne/{article}                a city article
 */
class CityController extends SiteController
{
    public function marketplace(Request $request, Market $market, string $state, string $city): View
    {
        [$state, $city] = $this->place($state, $city);
        $category = $request->query('category');
        $category = is_string($category) ? $category : null;

        return $this->channel(CityChannel::MARKETPLACE, $state, $city, [
            'market' => $market->browse($city, $request->query('q'), $category),
            'query' => trim((string) $request->query('q')),
            'category' => $category,
        ]);
    }

    public function blogs(string $state, string $city): View
    {
        [$state, $city] = $this->place($state, $city);
        $canWrite = $this->access->canWriteFor($this->viewer(), $city);
        $blogs = $this->onlyVisible($this->catalog->blogs($city, publicOnly: ! $canWrite))->filter(fn (Item $b) => ! blank($b->slug))->values();
        $posts = $this->onlyVisible($this->catalog->query(ContentType::BLOG_POST)->whereIn('parent_id', $blogs->pluck('id'))
            ->orderByDesc('published_at')->take(12)->get());

        return $this->channel(CityChannel::BLOGS, $state, $city, [
            'blogs' => $blogs,
            'posts' => $posts,
            'blogsById' => $blogs->keyBy('id'),
            'authors' => $this->authors($posts),
            'articles' => $this->onlyVisible($this->catalog->articles($city, publicOnly: ! $canWrite))->filter(fn (Item $a) => ! blank($a->slug))->values(),
            'canWrite' => $canWrite,
        ]);
    }

    public function communities(Request $request, string $state, string $city): View
    {
        [$state, $city] = $this->place($state, $city);
        $query = trim((string) $request->query('q'));
        $organisations = $this->onlyVisible($this->catalog->organisationsIn($city));
        if ($query !== '') {
            $organisations = $organisations->filter(fn (Item $o) => str_contains(mb_strtolower($o->title.' '.$o->summary.' '.implode(' ', $o->tags ?? [])), mb_strtolower($query)))->values();
        }

        return $this->channel(CityChannel::COMMUNITIES, $state, $city, ['organisations' => $organisations, 'query' => $query]);
    }

    public function events(Request $request, Calendar $calendar, string $state, string $city): View
    {
        [$state, $city] = $this->place($state, $city);
        $month = $request->query('month');

        return $this->channel(CityChannel::EVENTS, $state, $city, [
            'calendar' => $calendar->month($city, Calendar::monthOf(is_string($month) ? $month : null)),
            'upcoming' => $calendar->upcoming($city),
        ]);
    }

    public function event(string $state, string $city, string $event): View
    {
        [$state, $city] = $this->place($state, $city);
        $event = $this->visible($this->catalog->child(ContentType::EVENT, $city, $event), ContentType::EVENT);
        $host = $this->catalog->find($event->metadata['organisationId'] ?? null);

        return view('site.cities.event', [
            'state' => $state,
            'city' => $city,
            'event' => $event,
            'host' => $host !== null && $this->access->canView($this->viewer(), $host) ? $host : null,
            'canEdit' => $this->access->canManage($this->viewer(), $event),
        ]);
    }

    public function partners(string $state, string $city): View
    {
        [$state, $city] = $this->place($state, $city);

        return $this->channel(CityChannel::PARTNERS, $state, $city, ['partners' => $this->catalog->partnersIn($city)]);
    }

    public function article(string $state, string $city, string $article): View
    {
        [$state, $city] = $this->place($state, $city);

        return $this->showArticle($city, $article, [
            [$state->title, $this->urls->for($state)],
            [$city->title, $this->urls->for($city)],
        ]);
    }

    private function channel(string $channel, Item $state, Item $city, array $data): View
    {
        $view = $channel === CityChannel::MARKETPLACE ? 'marketplace' : $channel;

        return view("site.cities.{$view}", [
            'state' => $state,
            'city' => $city,
            'channel' => $channel,
            'canEdit' => $this->access->canManage($this->viewer(), $city),
            // A state with one city leads straight back here, so it is not linked.
            'stateUrl' => app(Places::class)->collapseState($this->viewer(), $state) === null ? $this->urls->for($state) : null,
            ...$data,
        ]);
    }

    /** @return array{0: Item, 1: Item} */
    private function place(string $stateSlug, string $citySlug): array
    {
        $state = $this->visible($this->catalog->state($stateSlug), ContentType::STATE);

        return [$state, $this->visible($this->catalog->city($state, $citySlug), ContentType::CITY)];
    }
}
