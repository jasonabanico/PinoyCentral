<?php

namespace App\Http\Controllers\Site;

use App\Models\Item;
use App\Site\Calendar;
use App\Site\ContentType;
use App\Site\Market;
use App\Site\PlaceChannel;
use App\Site\Places;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * A state or city page and its channels (App\Site\PlaceChannel). The place's own page is an overview
 * that features every channel equally; each channel has its own page:
 *
 *   /states/vic                 /cities/vic/melbourne                    overview
 *   /states/vic/marketplace     /cities/vic/melbourne/marketplace        the business directory
 *   /states/vic/blogs           /cities/vic/melbourne/blogs              blogs, their latest posts, the place's articles
 *   /states/vic/communities     /cities/vic/melbourne/communities        organisations
 *   /states/vic/whats-happening /cities/vic/melbourne/whats-happening    the events calendar (/{event} under a city)
 *   /states/vic/partners        /cities/vic/melbourne/partners           partners, with landing pages at /partners/{slug}
 *
 * A state's channels cover all of its cities. Each method serves both: $city is null for a state.
 */
class ChannelController extends SiteController
{
    public function overview(Market $market, Calendar $calendar, Places $places, string $state, ?string $city = null): View|RedirectResponse
    {
        $place = $this->place($state, $city);
        if ($place->content_type === ContentType::STATE && ($single = $places->collapseState($this->viewer(), $place)) !== null) {
            return redirect($single);
        }
        $posts = $this->latestPosts($place, 3);

        return $this->render(PlaceChannel::OVERVIEW, $place, [
            'cities' => $place->content_type === ContentType::STATE ? $this->onlyVisible($this->catalog->cities($place)) : collect(),
            'market' => $market->browse($place),
            'posts' => $posts,
            'authors' => $this->authors($posts),
            'organisations' => $this->onlyVisible($this->catalog->organisationsIn($place)),
            'upcoming' => $this->onlyVisible($calendar->upcoming($place, 3)),
            'partners' => $this->catalog->partnersIn($place),
        ]);
    }

    public function marketplace(Request $request, Market $market, string $state, ?string $city = null): View
    {
        $place = $this->place($state, $city);
        $category = $request->query('category');
        $category = is_string($category) ? $category : null;

        return $this->render(PlaceChannel::MARKETPLACE, $place, [
            'market' => $market->browse($place, $request->query('q'), $category),
            'query' => trim((string) $request->query('q')),
            'category' => $category,
        ]);
    }

    public function blogs(string $state, ?string $city = null): View
    {
        $place = $this->place($state, $city);
        $canWrite = $this->access->canWriteFor($this->viewer(), $place);
        $blogs = $this->onlyVisible($this->catalog->blogsIn($place, publicOnly: ! $canWrite))->filter(fn (Item $b) => ! blank($b->slug))->values();
        $posts = $this->latestPosts($place, 12);

        return $this->render(PlaceChannel::BLOGS, $place, [
            'blogs' => $blogs,
            'posts' => $posts,
            'authors' => $this->authors($posts),
            'articles' => $this->onlyVisible($this->catalog->articles($place, publicOnly: ! $canWrite))->filter(fn (Item $a) => ! blank($a->slug))->values(),
            'canWrite' => $canWrite,
        ]);
    }

    public function communities(Request $request, string $state, ?string $city = null): View
    {
        $place = $this->place($state, $city);
        $query = trim((string) $request->query('q'));
        $organisations = $this->onlyVisible($this->catalog->organisationsIn($place));
        if ($query !== '') {
            $organisations = $organisations->filter(fn (Item $o) => str_contains(mb_strtolower($o->title.' '.$o->summary.' '.implode(' ', $o->tags ?? [])), mb_strtolower($query)))->values();
        }

        return $this->render(PlaceChannel::COMMUNITIES, $place, ['organisations' => $organisations, 'query' => $query]);
    }

    public function events(Request $request, Calendar $calendar, string $state, ?string $city = null): View
    {
        $place = $this->place($state, $city);
        $month = $request->query('month');
        $calendarMonth = $calendar->month($place, Calendar::monthOf(is_string($month) ? $month : null));
        $calendarMonth['events'] = $this->onlyVisible($calendarMonth['events']);
        $visible = $calendarMonth['events']->pluck('id')->all();
        foreach ($calendarMonth['weeks'] as &$week) {
            foreach ($week as &$day) {
                $day['events'] = $day['events']->filter(fn (Item $e) => in_array($e->id, $visible, true))->values();
            }
        }
        unset($week, $day);

        return $this->render(PlaceChannel::EVENTS, $place, [
            'calendar' => $calendarMonth,
            'upcoming' => $this->onlyVisible($calendar->upcoming($place)),
        ]);
    }

    public function event(string $state, string $city, string $event): View
    {
        $city = $this->place($state, $city);
        $event = $this->visible($this->catalog->child(ContentType::EVENT, $city, $event), ContentType::EVENT);
        $host = $this->catalog->find($event->metadata['organisationId'] ?? null);

        return view('site.places.event', [
            'city' => $city,
            'event' => $event,
            'host' => $host !== null && $this->access->canView($this->viewer(), $host) ? $host : null,
            'canEdit' => $this->access->canManage($this->viewer(), $event),
        ]);
    }

    public function partners(string $state, ?string $city = null): View
    {
        $place = $this->place($state, $city);

        return $this->render(PlaceChannel::PARTNERS, $place, ['partners' => $this->catalog->partnersIn($place)]);
    }

    /** A city's article: /cities/vic/melbourne/{article}. (A state's is in PlaceController.) */
    public function cityArticle(string $state, string $city, string $article): View
    {
        $city = $this->place($state, $city);
        $state = $this->stateOf($city);

        return $this->showArticle($city, $article, [[$state->title, $this->urls->for($state)], [$city->title, $this->urls->for($city)]]);
    }

    /** The newest posts of a place's blogs. */
    private function latestPosts(Item $place, int $count): Collection
    {
        $blogIds = $this->catalog->blogsIn($place)->pluck('id');

        return $this->onlyVisible($this->catalog->query(ContentType::BLOG_POST)->whereIn('parent_id', $blogIds)
            ->orderByDesc('published_at')->take($count)->get());
    }

    private function render(string $channel, Item $place, array $data): View
    {
        $state = $this->stateOf($place);
        $isCity = $place->content_type === ContentType::CITY;
        $view = $channel === PlaceChannel::OVERVIEW ? 'overview' : $channel;

        return view("site.places.{$view}", [
            'place' => $place,
            'state' => $state,
            'isCity' => $isCity,
            'channel' => $channel,
            'canEdit' => $this->access->canManage($this->viewer(), $place),
            // A state with one city leads straight to it, so its page is not linked from the city.
            'stateUrl' => $isCity && app(Places::class)->collapseState($this->viewer(), $state) === null ? $this->urls->for($state) : null,
            ...$data,
            'blogsById' => $this->catalog->findMany(($data['posts'] ?? collect())->pluck('parent_id')),
        ]);
    }

    private function stateOf(Item $place): Item
    {
        return $place->content_type === ContentType::STATE ? $place : $this->catalog->find($place->parent_id);
    }

    private function place(string $stateSlug, ?string $citySlug): Item
    {
        $state = $this->visible($this->catalog->state($stateSlug), ContentType::STATE);

        return $citySlug === null ? $state : $this->visible($this->catalog->city($state, $citySlug), ContentType::CITY);
    }
}
