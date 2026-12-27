<?php

namespace App\Http\Middleware;

use App\Actions\Claims\ReleaseExpiredClaims;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Releases expired claims while the application is used, at most once a minute, so no
 * scheduler or worker is needed.
 */
class ExpireClaims
{
    public function __construct(private readonly ReleaseExpiredClaims $releaseExpiredClaims) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ((int) config('claims.expiry_hours') > 0 && Cache::add('claims:expiry-checked', true, 60)) {
            $this->releaseExpiredClaims->handle();
        }

        return $next($request);
    }
}
