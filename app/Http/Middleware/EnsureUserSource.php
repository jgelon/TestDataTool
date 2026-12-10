<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserSource
{
    /**
     * Only let the request through while accounts are managed the given way
     * (AUTH_USER_SOURCE), for example `EnsureUserSource::class.':local'`.
     */
    public function handle(Request $request, Closure $next, string $source): Response
    {
        abort_unless(config('auth.user_source') === $source, 404);

        return $next($request);
    }
}
