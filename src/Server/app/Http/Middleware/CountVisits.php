<?php

namespace App\Http\Middleware;

use App\Site\Stats;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Counts a public page once it has been sent, so counting never slows a page down or breaks it. */
class CountVisits
{
    /** Set by layouts/site to the id of the Item the page is about. */
    public const ITEM = 'stats.item';

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200
            || ! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            || $request->is('account', 'account/*', 'admin', 'admin/*', 'login', 'register', 'up')) {
            return;
        }

        try {
            if (Stats::counts($request)) {
                app(Stats::class)->view($request, $request->attributes->get(self::ITEM));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
