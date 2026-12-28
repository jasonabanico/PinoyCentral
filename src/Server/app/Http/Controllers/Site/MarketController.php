<?php

namespace App\Http\Controllers\Site;

use App\Models\Item;
use App\Site\Categories;
use App\Site\ContentType;
use App\Site\Enquiries;
use App\Site\Market;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The Market (LocalHubs' business directory): /market, /market/vic, /market/vic/melbourne, and each
 * listing at /market/vic/melbourne/{business}, with its articles and a contact form.
 */
class MarketController extends SiteController
{
    public function index(Request $request, Market $market): View
    {
        return $this->listing($request, $market, null, null);
    }

    public function state(Request $request, Market $market, string $state): View
    {
        return $this->listing($request, $market, $this->findState($state), null);
    }

    public function city(Request $request, Market $market, string $state, string $city): View
    {
        $state = $this->findState($state);

        return $this->listing($request, $market, $state, $this->visible($this->catalog->city($state, $city), ContentType::CITY));
    }

    public function show(Request $request, string $state, string $city, string $business): View
    {
        [$state, $city, $business] = $this->findBusiness($state, $city, $business);

        return $this->profile($request, $state, $city, $business);
    }

    public function article(string $state, string $city, string $business, string $article): View
    {
        [$state, $city, $business] = $this->findBusiness($state, $city, $business);

        return $this->showArticle($business, $article, [
            ['Market', '/market'],
            [$city->title, $this->urls->market($state, $city)],
            [$business->title, $this->urls->for($business)],
        ]);
    }

    public function contact(Request $request, Enquiries $enquiries, string $state, string $city, string $business): RedirectResponse
    {
        [, , $business] = $this->findBusiness($state, $city, $business);
        abort_if(blank($business->metadata['contactEmail'] ?? null), 404);
        $url = $this->urls->for($business);

        // A filled-in hidden field means a robot: say it was sent and do nothing.
        if (filled($request->input('website'))) {
            return redirect("{$url}?sent=1#contact");
        }

        $input = $request->validateWithBag('enquiry', [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'category' => ['required', Rule::in(Enquiries::CATEGORIES)],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $sent = $enquiries->send($business, [
            'name' => trim($input['name']), 'email' => trim($input['email']),
            'category' => $input['category'], 'message' => trim($input['message']),
        ], url($url));

        return $sent
            ? redirect("{$url}?sent=1#contact")
            : redirect("{$url}#contact")->withInput()->withErrors(['send' => 'We could not send your message. Please try again later.'], 'enquiry');
    }

    private function listing(Request $request, Market $market, ?Item $state, ?Item $city): View
    {
        $category = is_string($request->query('category')) ? $request->query('category') : null;
        if ($category !== null && Categories::find($category) === null) {
            $category = null;
        }
        $query = trim((string) $request->query('q'));
        $area = $city ?? $state;

        return view('site.market.index', [
            'state' => $state,
            'city' => $city,
            'query' => $query,
            'category' => $category,
            'market' => $market->browse($area, $query, $category),
            'states' => $state === null ? $this->onlyVisible($this->catalog->states()) : collect(),
            'cities' => $this->onlyVisible($this->catalog->cities($state)),
        ]);
    }

    private function profile(Request $request, Item $state, Item $city, Item $business): View
    {
        $organisations = $this->onlyVisible($this->catalog->findMany((array) ($business->metadata['organisationIds'] ?? []))->values());

        return view('site.market.show', [
            'state' => $state,
            'city' => $city,
            'business' => $business,
            'categories' => Categories::forSlugs(Market::categoriesOf($business)),
            'organisations' => $organisations,
            'events' => $this->eventsOf($business),
            'sections' => $this->sections($request, $business, 'Profile'),
            'sent' => $request->query('sent') === '1',
            'canEdit' => $this->access->canManage($this->viewer(), $business),
            'enquiryCategories' => Enquiries::CATEGORIES,
        ]);
    }

    private function findState(string $slug): Item
    {
        return $this->visible($this->catalog->state($slug), ContentType::STATE);
    }

    /** @return array{0: Item, 1: Item, 2: Item} */
    private function findBusiness(string $stateSlug, string $citySlug, string $slug): array
    {
        $state = $this->findState($stateSlug);
        $city = $this->visible($this->catalog->city($state, $citySlug), ContentType::CITY);

        return [$state, $city, $this->visible($this->catalog->child(ContentType::BUSINESS, $city, $slug), ContentType::BUSINESS)];
    }
}
