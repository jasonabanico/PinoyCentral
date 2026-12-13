<?php

namespace App\Providers;

use App\Auth\JwtTokens;
use App\Ledger\Ledger;
use App\Ledger\LedgerKindDefinition;
use App\Ledger\LedgerKindRegistry;
use App\Models\User;
use App\Search\ItemSearchMapper;
use App\Search\ItemSearchSync;
use App\Search\MySqlSearchIndex;
use App\Search\SearchIndex;
use App\Search\SearchSchemaRegistry;
use App\Services\ItemService;
use App\Site\Access;
use App\Site\Catalog;
use App\Site\SiteSearchMapper;
use App\Site\Urls;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Ledger: the kinds this site accepts come from config/ledger.php.
        $this->app->singleton(LedgerKindRegistry::class, function () {
            $registry = new LedgerKindRegistry;
            foreach (config('ledger.kinds', []) as $kind => $options) {
                $registry->register(LedgerKindDefinition::fromConfig($kind, $options));
            }

            return $registry;
        });
        $this->app->singleton(Ledger::class);

        // Search: one index for every content type; schemas come from config/search.php.
        $this->app->singleton(SearchSchemaRegistry::class, fn () => SearchSchemaRegistry::fromConfig(config('search.schemas', [])));
        $this->app->singleton(SearchIndex::class, fn ($app) => new MySqlSearchIndex(
            $app->make(SearchSchemaRegistry::class),
            (int) config('search.max_take', 100),
        ));
        // PinoyCentral: one Catalog per request (it caches lookups), and its own search addresses.
        $this->app->scoped(Catalog::class);
        $this->app->scoped(Access::class);
        $this->app->scoped(Urls::class);
        $this->app->bind(ItemSearchMapper::class, fn ($app) => new SiteSearchMapper(
            config('search.site_key'), $app->make(Urls::class), $app->make(Catalog::class),
        ));
        $this->app->scoped(ItemSearchSync::class, fn ($app) => new ItemSearchSync(
            $app->make(SearchIndex::class),
            $app->make(ItemSearchMapper::class),
            $app->make(SearchSchemaRegistry::class),
            config('search.site_key'),
        ));
        $this->app->scoped(ItemService::class, fn ($app) => new ItemService($app->make(ItemSearchSync::class)));
        $this->app->singleton(JwtTokens::class);
    }

    public function boot(): void
    {
        // The partners below every page are the local ones for the state or city in the address, if any.
        View::composer('partials.partners-strip', function ($view) {
            $route = request()->route();
            $state = $route?->parameter('state');
            if (! is_string($state)) {
                return;
            }
            $catalog = app(Catalog::class);
            $place = $catalog->state($state);
            $city = $route->parameter('city');
            if ($place !== null && is_string($city)) {
                $place = $catalog->city($place, $city) ?? $place;
            }
            $view->with('partnerPlace', $place);
        });

        // Five contact-form messages per address in ten minutes, so the form cannot flood a listing.
        RateLimiter::for('enquiry', fn (Request $request) => Limit::perMinutes(10, 5)->by($request->ip()));
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        Auth::viaRequest('jwt', function (Request $request) {
            $token = $request->bearerToken();
            if ($token === null) {
                return null;
            }
            $id = app(JwtTokens::class)->userId($token);

            return $id === null ? null : User::query()->find($id);
        });
    }
}
