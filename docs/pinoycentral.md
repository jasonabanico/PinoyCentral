# PinoyCentral

The site is in `src/Server`: `app/Site` holds the rules, `app/Http/Controllers/Site` the public pages,
`app/Http/Controllers/Account` the member area, and `resources/views` the Blade templates. The stylesheet
(`public/css/site.css`) started as LocalHubs' own and now follows the Airbnb DESIGN.md
(github.com/VoltAgent/awesome-design-md, `design-md/airbnb`) in Pinoy Central's own colours.

## Look and feel

Airbnb's structure, Pinoy Central's colours (indigo `#1c1042`, crimson `#c42b50`/`#a8213f`, gold `#e7b84a`,
pink `#e85476`, page `#faf7f9`):

- White 80px top bar with the transparent pin logo at the left, the main links in the middle, a pill search and
  the account at the right. Every page's headline band keeps the indigo-to-crimson gradient.
- Photo-first cards (`partials/card.blade.php`, used by the business, event, post and organisation cards):
  a 14px-rounded plate, then the title and quiet lines; the whole card is the link. With no picture
  (`logoUrl`, `imageUrl`) the plate is a brand-colour tile with the category icon or the event's date.
- Cards sit four across in rows (`.card-grid`), each row headed by its title and a "See all" link. A place's
  overview is one row per channel, in the channel order.
- Pill search bar with a round crimson button (`partials/pill-search.blade.php`); the channel bar and the
  Marketplace categories are Airbnb's icon-over-label strip.
- Detail pages (listing, event, organisation): the story on the left, a sticky card on the right (the contact
  form on a listing). One shadow tier (`--float`), 8px buttons, a light three-column footer.
- Inter stands in for Airbnb Cereal. Content starts at the header's left edge (1200px container).

## Content model

Everything is a RegalCms `Item`, told apart by `content_type` (see `App\Site\ContentType`).

| Type | Parent (`parent_id`) | Slug unique | Notes |
|---|---|---|---|
| `state` | none | among states | `metadata.code` = `VIC` |
| `city` | its state | within the state | |
| `business` | its city | within the city | A Market listing. `metadata`: `categories[]` (up to 5 slugs from `resources/data/market-categories.json`), `contactEmail` (never shown), `contactPhone`, `website`, `address`, `logoUrl`, `organisationIds[]`, `featuredUntil`, `approved` |
| `organisation` | the city it is based in, or none | site-wide | Same contact fields; `approved` |
| `profile` | none | site-wide | A member's profile. `owner_id` = user id, slug = username (their public name) |
| `article` | a profile, state, city, business, organisation or event | within the parent | `sort_order` sets the order |
| `blog` | a profile, state, city, business or organisation | site-wide | |
| `blog-post` | its blog | within the blog | `published_at` orders the blog |
| `event` | its city | within the city | See Partner microsites. On the city's What's Happening calendar. `metadata`: `startsAt`, `endsAt` (`2026-12-24T18:00`, wall-clock time in `config('site.timezone')`, default Australia/Melbourne), `venue`, `address`, `website`, `price`, `imageUrl`, `organisationId` (host), `approved` |
| `partner` | none | site-wide | A landing page. `metadata`: `logoUrl`, `website`, `cityIds[]` (the cities whose Partners channel lists it; empty = every city). `sort_order` sets the order |

`ancestor_ids` always holds the chain above an Item (`[state, city]` for a listing), so "everything in
Victoria" is one JSON query. `App\Site\Editor` keeps it right when a listing moves city.

The public sees an Item only when it is **Published** and **Public** and everything above it is too.
Drafts are visible to their managers, with a Draft badge.

## Addresses

Built in `App\Site\Urls`:

```
/states/vic                          /states/vic/{article}
/cities/vic/melbourne                /cities/vic/melbourne/{article}
/states/vic/{channel}   /cities/vic/melbourne/{channel}   channel = marketplace, blogs, communities, whats-happening (?month=2026-12), partners
/cities/vic/melbourne/whats-happening/{event}   and /{event}/{article}
/partners                            /partners/{partner}
/out/{id}                            counts a click, then goes to the Item's website
/market   /market/vic   /market/vic/melbourne            ?q=  ?category=
/market/vic/melbourne/{business}     /market/vic/melbourne/{business}/{article}
/organisations/{organisation}        /organisations/{organisation}/{article}
/users/{username}                    /users/{username}/{article}
/ambassadors                         community ambassadors
/blogs/{blog}                        /blogs/{blog}/{post}
/search?q=
```

Each profile page (listing, organisation, member) has tabs: its own first tab, **Articles** and **Blogs**
(`?tab=articles`, `?tab=blogs`).

A **state** or **city** page has channels instead (`App\Site\PlaceChannel`, `ChannelController`). Its own
page is an **overview** that features every channel equally, a panel each with a taste of what is in it.
Each channel has its own page below the place: **Marketplace** (the business directory), **Blogs** (the
place's blogs, their latest posts and its articles), **Communities** (organisations), **What's Happening**
(the events calendar, `App\Site\Calendar`; a first layout until the design arrives) and **Partners**. A
state's channels cover all of its cities. State and city articles cannot take a channel's slug.

As in LocalHubs, single places collapse (`App\Site\Places`): with one state, `/` and `/states` redirect
(302) to it, and a state with one city redirects to the city, in one hop. Only places the visitor may
see count. Only the overview is redirected: `/states/vic/blogs` and the other channels stay reachable.
Turn it off with `SITE_COLLAPSE_SINGLE_PLACES=false`.

## Who can do what

`App\Site\Access`:

- **Site admins** (`users.is_admin`, set with `php artisan pinoy:admin`) do everything: add states and
  cities, approve listings and organisations, feature listings.
- **Members** (anyone who joins at `/register`) get a profile, and can list businesses and add
  organisations and events. A new listing, organisation or event stays a draft until a site admin approves it
  (`/account`, "Waiting for review"). After that its owner can hide or show it.
- Whoever **manages** an Item (its owner, or someone added under "Managers" on its edit page) edits it and
  writes its articles and blogs. A state's managers also manage its cities. This is how a city gets its
  own writers without being a site admin.
- A blog's managers write its posts.
- Partners are added by site admins, who can add managers to let a partner edit its own landing page.

## Partner microsites

Everyone who takes part in an event has a page, and the pages link to each other (`App\Site\Events`):

- **Event**: `program` (a line each: `10:00 am | Parade`), host (`organisationId`, an organisation **or** a business),
  `supplierIds[]` (businesses), `ambassadorIds[]` (profiles), stories (its articles) and photos. Once it is over, the same
  address leads with `report` and the gallery, and the ticket links go. What's Happening lists past events that have either.
- **Organisers, suppliers and community organisations**: their pages list their coming and past events. Suppliers are
  ordinary `business` Items, so they are in the Marketplace already.
- **Community ambassadors** (`App\Site\Members`): profiles with `ambassador` and `displayName`, listed at `/ambassadors`,
  with their stories and the events they cover.
- `social` (Facebook, Instagram, TikTok, YouTube) on businesses, organisations and profiles; only addresses on those sites.

Whoever manages the host manages its events. Only a **site admin** makes someone an ambassador (on their profile page), sets
the name shown, or marks an event `coBranded` ("A Pinoy Central event"). Once an event is approved, a member can add only a
host, supplier or ambassador that they manage; a site admin adds others. So nobody can put a name on a live event unchecked.

## The Market

`App\Site\Market`. Without search words, listings come from Items: public listings in public places,
featured first, then A to Z, with counts per category and per city. With search words, the matching ids
come from **RegalCms Search** (`search_documents`, MySQL full-text), filtered by the `state`, `city` and
`category` attributes declared for `business` in `config/search.php`. `App\Site\SiteSearchMapper` writes
those values and each Item's real address into the index. `php artisan search:reindex` rebuilds it.

The contact form on a listing emails the listing's address (with the visitor as reply-to; the address is
never shown) and appends an `enquiry` entry to the RegalCms Ledger. It is limited to five messages per
visitor in ten minutes and has a hidden honeypot field.

## Photos

`App\Site\Photos` keeps what members upload; `App\Site\PhotoForm` is the photo part of the edit forms.

- Logo (`logoUrl`), cover (`imageUrl`) and gallery (`photos[] = {url, caption}`, up to 60) live in an Item's `metadata`.
  A logo or cover can also be an https address elsewhere.
- Each upload is re-drawn as a 1600px and a 640px copy, which also drops hidden details such as where it was taken.
  Files go to `public/uploads` (`PHOTOS_PATH`), which is not in git: **back it up with the database**.
- The browser shrinks photos before sending them (`public/js/site.js`). A photo no Item refers to any more is deleted.

## Sharing

`App\Site\Share` gives every page its Open Graph tags. The picture is the cover, else the first gallery photo, else the
logo, else `/img/pinoycentral-og.jpg`. Pass `pageItem` to `layouts.site` on a page about one Item. Set `APP_URL`, and serve
the live site over https, so the addresses are right. Facebook groups have no API: share to the page, then by hand.

## Visitor statistics

`App\Site\Stats`, at `/account/stats` for site admins; an Item's managers see its last 30 days on its edit page. Daily
totals only, with no cookies. Robots, site admins and the member area are not counted. Website and ticket links go through
`/out/{id}`, which counts the click and leads only to the address saved on that Item. Behind a proxy or CDN, set up
Laravel's trusted proxies, or every visitor looks like the same one.

## Not carried over from LocalHubs (yet)

- Skipping a state page that has only one city (LocalHubs' "collapse single paths"). With one city, the
  state page still lists it, so the state's own articles and blogs stay reachable.
- Azure AD sign-in: PinoyCentral uses its own accounts (session for the site, JWT for the admin API).
- ABN fields and verification, which are Australian-business specific.
