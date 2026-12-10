<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLocalUserSource
{
    /**
     * Local user administration only exists while accounts are managed by this
     * application. With an external identity provider the routes disappear.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('auth.user_source') === 'local', 404);

        return $next($request);
    }
}
