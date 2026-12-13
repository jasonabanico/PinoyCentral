# PinoyCentral

The site is in `src/Server`: `app/Site` holds the rules, `app/Http/Controllers/Site` the public pages,
`app/Http/Controllers/Account` the member area, and `resources/views` the Blade templates. The stylesheet
(`public/css/site.css`) is LocalHubs' own, in Philippine flag colours.

## Content model

Everything is a RegalCms `Item`, told apart by `content_type` (see `App\Site\ContentType`).

| Type | Parent (`parent_id`) | Slug unique | Notes |
|---|---|---|---|
| `state` | none | among states | `metadata.code` = `VIC` |
| `city` | its state | within the state | |
| `business` | its city | within the city | A Market listing. `metadata`: `categories[]` (up to 5 slugs from `resources/data/market-categories.json`), `contactEmail` (never shown), `contactPhone`, `website`, `address`, `logoUrl`, `organisationIds[]`, `featuredUntil`, `approved` |
| `organisation` | the city it is based in, or none | site-wide | Same contact fields; `approved` |
| `profile` | none | site-wide | A member's profile. `owner_id` = user id, slug = username (their public name) |
| `article` | a profile, state, city, business or organisation | within the parent | `sort_order` sets the order |
| `blog` | a profile, state, city, business or organisation | site-wide | |
| `blog-post` | its blog | within the blog | `published_at` orders the blog |
| `event` | its city | within the city | On the city's What's Happening calendar. `metadata`: `startsAt`, `endsAt` (`2026-12-24T18:00`, wall-clock time in `config('site.timezone')`, default Australia/Melbourne), `venue`, `address`, `website`, `price`, `imageUrl`, `organisationId` (host), `approved` |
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
/cities/vic/melbourne/whats-happening/{event}
/partners                            /partners/{partner}
/market   /market/vic   /market/vic/melbourne            ?q=  ?category=
/market/vic/melbourne/{business}     /market/vic/melbourne/{business}/{article}
/organisations/{organisation}        /organisations/{organisation}/{article}
/users/{username}                    /users/{username}/{article}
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

## The Market

`App\Site\Market`. Without search words, listings come from Items: public listings in public places,
featured first, then A to Z, with counts per category and per city. With search words, the matching ids
come from **RegalCms Search** (`search_documents`, MySQL full-text), filtered by the `state`, `city` and
`category` attributes declared for `business` in `config/search.php`. `App\Site\SiteSearchMapper` writes
those values and each Item's real address into the index. `php artisan search:reindex` rebuilds it.

The contact form on a listing emails the listing's address (with the visitor as reply-to; the address is
never shown) and appends an `enquiry` entry to the RegalCms Ledger. It is limited to five messages per
visitor in ten minutes and has a hidden honeypot field.

## Not carried over from LocalHubs (yet)

- Skipping a state page that has only one city (LocalHubs' "collapse single paths"). With one city, the
  state page still lists it, so the state's own articles and blogs stay reachable.
- Logo upload: listings take a logo address (https) instead.
- Azure AD sign-in: PinoyCentral uses its own accounts (session for the site, JWT for the admin API).
- ABN fields and verification, which are Australian-business specific.
