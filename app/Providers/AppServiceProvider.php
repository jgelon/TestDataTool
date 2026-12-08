<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use App\Policies\RolePolicy;
use App\Actions\Users\IssueApiToken;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
        Gate::policy(Role::class, RolePolicy::class);

        // API tokens are only accepted as a bearer token, never in the URL, where they would end up in logs.
        Auth::viaRequest('api-token', function (Request $request): ?User {
            $token = $request->bearerToken();

            return $token === null || $token === ''
                ? null
                : User::query()->where('api_token', IssueApiToken::hash($token))->first();
        });

        // Limits requests per address, applied before authentication so token guessing is throttled too.
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));
    }
}
