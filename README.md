# PinoyCentral

PinoyCentral is the Filipino community's hub: a **Market** of Filipino businesses, **states and cities**
with their own pages, **organisations**, and **articles and blogs** written by members and by the people
who run each place, business and organisation.

It is a version of [LocalHubs](https://github.com/jasonabanico/LocalHubs) built on
[RegalCms](https://github.com/jasonabanico/RegalCms) (Laravel 13, Lighthouse GraphQL, MySQL). Everything
is a RegalCms Item; the Market search runs on RegalCms Search; contact-form messages go to the RegalCms
Ledger.

| LocalHubs | PinoyCentral |
|---|---|
| Business directory (Companies) | **Market** (listings) |
| State, City, Suburb | **State and City** only |
| Pages | **Articles** (on members, states, cities, listings and organisations) |
| Blogs (personal, official, independent) | **Blogs** on members, states, cities, listings and organisations |
| Organisations | Organisations |
| .NET MVC + EF Core + React admin | Laravel Blade site + member area, on the RegalCms API and React admin |

It starts with one place, **Victoria → Melbourne**. Site admins add more states and cities in `/account`.

## Quick start

```sh
docker compose up -d                       # MySQL on 3306, with pinoycentral and pinoycentral_test

cd src/Server
composer install
cp .env.example .env
php artisan key:generate
# set JWT_KEY in .env to a random string of 32+ characters, e.g. `openssl rand -hex 32`
php artisan migrate --seed                 # tables, then Victoria and Melbourne
php artisan search:indexes
php artisan pinoy:admin you@example.com --name="Your Name" --username=yourname   # your site admin account
php artisan serve                          # http://localhost:8000
```

Run the tests with `php artisan test` in `src/Server` (they use the `pinoycentral_test` database).

The RegalCms admin (raw Items, GraphQL) still works: see [Setup](docs/setup.md). It signs in with the same
accounts as the site.

## Docs

- [PinoyCentral](docs/pinoycentral.md): content model, addresses, who can do what, the Market
- [Setup](docs/setup.md), [GraphQL API](docs/graphql.md), [Ledger and Search](docs/ledger-and-search.md),
  [Porting notes](docs/porting-notes.md): the RegalCms base
