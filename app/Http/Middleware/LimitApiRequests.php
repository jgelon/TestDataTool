<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits API requests per IP address, before the request is authenticated, so
 * guessing tokens is throttled as well.
 *
 * This is deliberately not Laravel's ThrottleRequests: Laravel always sorts
 * that middleware after authentication, which would leave failed
 * authentication attempts unlimited.
 */
class LimitApiRequests
{
    public function __construct(private readonly RateLimiter $limiter) {}

    /**
     * The number of requests per minute is set with RATE_LIMIT_API (config/limits.php).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $max = max(1, (int) config('limits.api_per_minute'));
        $key = 'api:'.sha1((string) $request->ip());

        if ($this->limiter->tooManyAttempts($key, $max)) {
            $retryAfter = $this->limiter->availableIn($key);

            throw new ThrottleRequestsException('Too Many Attempts.', headers: [
                'Retry-After' => $retryAfter,
                'X-RateLimit-Limit' => $max,
                'X-RateLimit-Remaining' => 0,
            ]);
        }

        $this->limiter->hit($key, 60);

        $response = $next($request);

        $response->headers->add([
            'X-RateLimit-Limit' => $max,
            'X-RateLimit-Remaining' => $this->limiter->remaining($key, $max),
        ]);

        return $response;
    }
}
