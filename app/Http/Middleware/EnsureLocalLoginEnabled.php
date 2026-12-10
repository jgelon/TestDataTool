<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLocalLoginEnabled
{
    /**
     * Password login (and the password reset that goes with it) exists while accounts
     * are local, or when OpenID is active and OIDC_LOCAL_LOGIN keeps it as a fallback.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            config('auth.user_source') === 'local' || config('oidc.local_login'),
            404,
        );

        return $next($request);
    }
}
