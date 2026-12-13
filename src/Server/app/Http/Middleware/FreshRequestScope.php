<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Starts each web request with a fresh Catalog (and the other scoped services), so lookups it keeps
 * for a request never outlive it, also where one process serves many requests (tests, Octane).
 */
class FreshRequestScope
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->forgetScopedInstances();

        return $next($request);
    }
}
