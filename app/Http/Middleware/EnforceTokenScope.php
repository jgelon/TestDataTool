<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read-only tokens may only make requests that do not change anything. This
 * runs before the request body is validated, and in addition to the owner's own
 * permissions, which are still checked per route.
 */
class EnforceTokenScope
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        if (! in_array($request->method(), self::SAFE_METHODS, true) && ($token === null || ! $token->canWrite())) {
            abort(403, __('This token is read only.'));
        }

        return $next($request);
    }
}
