<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use App\Actions\Audit\RecordAudit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Gate::policy(User::class, UserPolicy::class);

        $this->configureApiDocumentation();

        $this->configureSignInTracking();

        // API tokens are only accepted as a bearer token, never in the URL, where they would end up in logs.
        Auth::viaRequest('api-token', function (Request $request): ?User {
            $plainTextToken = $request->bearerToken();

            if ($plainTextToken === null || $plainTextToken === '') {
                return null;
            }

            $token = PersonalAccessToken::findActive($plainTextToken);

            if ($token === null) {
                return null;
            }

            $token->recordUse();

            return $token->user->withAccessToken($token);
        });
    }

    /**
     * The OpenAPI document is generated from the API routes, form requests and
     * resources by Scramble, so it follows the code and needs no manual upkeep.
     * Swagger UI (resources/views/admin/api-docs.blade.php) renders it for users.
     */
    private function configureApiDocumentation(): void
    {
        // Scramble's own viewer stays off: only the document is exposed, on the path
        // the Swagger UI page loads (keep in sync with admin/api-docs.blade.php).
        Scramble::configure()
            ->expose(document: '/admin/api-docs/openapi.json')
            ->withDocumentTransformers(function (OpenApi $openApi): void {
                // Matches the 'api-token' guard: tokens are only accepted as a bearer token.
                $openApi->secure(SecurityScheme::http('bearer'));
            });

        // Scramble applies this gate to the document outside the local environment.
        // It mirrors the 'auth' + 'verified' middleware that protects the Swagger UI page.
        Gate::define('viewApiDocs', fn (?User $user): bool => $user !== null
            && (! $user instanceof MustVerifyEmail || $user->hasVerifiedEmail()));
    }

    /**
     * Remember when users sign in, and record sign-ins and failed attempts in the audit trail.
     * Password login and single sign-on both end in a session login, so one listener covers them.
     */
    private function configureSignInTracking(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            // The base query builder leaves updated_at alone: signing in does not change the account itself.
            User::query()->whereKey($event->user->getAuthIdentifier())->toBase()->update(['last_login_at' => now()]);

            // Only real sign-ins are audited, not a session that is restored from the "remember me" cookie.
            if (request()->routeIs('oidc.callback') || (request()->isMethod('post') && request()->is('login'))) {
                // The session does not know the user yet while this event runs, so the actor is passed along.
                app(RecordAudit::class)->handle('auth.login', $event->user, [
                    'method' => request()->routeIs('oidc.callback') ? 'single sign-on' : 'password',
                ], actor: $event->user);
            }
        });

        Event::listen(Failed::class, function (Failed $event): void {
            app(RecordAudit::class)->handle('auth.login_failed', $event->user, [
                'email' => Str::limit((string) ($event->credentials['email'] ?? ''), 255, ''),
            ]);
        });
    }
}
