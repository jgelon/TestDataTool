<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Audit\RecordAudit;
use App\Actions\Oidc\CompleteOidcLogin;
use App\Actions\Oidc\OidcLoginException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

class OidcController extends Controller
{
    private const DRIVER = 'openidconnect';

    private const REAUTHENTICATION_SESSION_KEY = 'oidc.reauthentication';

    private const AUTH_TIME_CLOCK_SKEW = 60;

    private const AUTH_TIME_MAX_AGE = 300;

    /**
     * Send the user to the identity provider.
     */
    public function redirect(Request $request): RedirectResponse
    {
        try {
            $this->ensureConfigured();

            return Socialite::driver(self::DRIVER)->redirect();
        } catch (OidcLoginException $exception) {
            return $this->failed($request, $exception->getMessage());
        } catch (Exception $exception) {
            report($exception);

            return $this->failed($request, __('The identity provider could not be reached.'));
        }
    }

    /**
     * Handle the return of the user from the identity provider.
     */
    public function callback(Request $request, CompleteOidcLogin $completeOidcLogin): RedirectResponse
    {
        $reauthentication = $request->session()->pull(self::REAUTHENTICATION_SESSION_KEY);
        $isReauthentication = $reauthentication !== null;

        if ($request->query->has('error')) {
            return $this->failed($request, __('The identity provider refused the sign-in.'), $isReauthentication);
        }

        try {
            $this->ensureConfigured();

            $identity = Socialite::driver(self::DRIVER)->user();

            if ($isReauthentication) {
                if (! is_array($reauthentication)) {
                    throw new OidcLoginException(__('The identity provider did not confirm a recent sign-in.'));
                }

                return $this->completeReauthentication($request, $identity, $reauthentication);
            }

            if (Auth::guard('web')->check()) {
                return redirect()->intended(route('dashboard', absolute: false));
            }

            $user = $completeOidcLogin->handle($identity);
        } catch (OidcLoginException $exception) {
            return $this->failed($request, $exception->getMessage(), $isReauthentication);
        } catch (Exception $exception) {
            report($exception);

            return $this->failed($request, __('The identity provider did not accept the sign-in.'), $isReauthentication);
        }

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Require the signed-in user to authenticate again with the identity provider.
     */
    public function reauthenticate(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User && filled($user->oidc_subject), 403);

        try {
            $this->ensureConfigured();

            $request->session()->put(self::REAUTHENTICATION_SESSION_KEY, [
                'user_id' => (string) $user->getAuthIdentifier(),
                'started_at' => now()->getTimestamp(),
            ]);

            return Socialite::driver(self::DRIVER)
                ->with(['max_age' => 0, 'prompt' => 'login'])
                ->redirect();
        } catch (OidcLoginException $exception) {
            $request->session()->forget(self::REAUTHENTICATION_SESSION_KEY);

            return to_route('password.confirm')->withErrors(['oidc' => $exception->getMessage()]);
        } catch (Exception $exception) {
            report($exception);
            $request->session()->forget(self::REAUTHENTICATION_SESSION_KEY);

            return to_route('password.confirm')
                ->withErrors(['oidc' => __('The identity provider could not be reached.')]);
        }
    }

    /**
     * @param  array<string, mixed>  $reauthentication
     *
     * @throws OidcLoginException
     */
    private function completeReauthentication(
        Request $request,
        SocialiteUser $identity,
        array $reauthentication,
    ): RedirectResponse {
        $user = $request->user();
        $reauthenticationUserId = $reauthentication['user_id'] ?? null;
        $startedAt = $reauthentication['started_at'] ?? null;
        $claims = (array) $identity->getRaw();
        $authTime = filter_var($claims['auth_time'] ?? null, FILTER_VALIDATE_INT);

        if (! $user instanceof User
            || ! is_string($reauthenticationUserId)
            || $reauthenticationUserId !== (string) $user->getAuthIdentifier()
            || ! is_string($user->oidc_subject)
            || $user->oidc_subject !== $identity->getId()
            || ! is_int($startedAt)
            || ! is_int($authTime)) {
            throw new OidcLoginException(__('The identity provider did not confirm a recent sign-in.'));
        }

        $now = now()->getTimestamp();
        $earliestValidAuthTime = max(
            $startedAt - self::AUTH_TIME_CLOCK_SKEW,
            $now - self::AUTH_TIME_MAX_AGE,
        );

        if ($authTime < $earliestValidAuthTime || $authTime > $now + self::AUTH_TIME_CLOCK_SKEW) {
            throw new OidcLoginException(__('The identity provider did not confirm a recent sign-in.'));
        }

        $request->session()->put('auth.password_confirmed_at', $now);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * @throws OidcLoginException
     */
    private function ensureConfigured(): void
    {
        foreach (['base_url', 'client_id', 'client_secret'] as $key) {
            if (blank(config('services.'.self::DRIVER.'.'.$key))) {
                throw new OidcLoginException(__('Single sign-on is not configured.'));
            }
        }
    }

    private function failed(Request $request, string $message, bool $isReauthentication = false): RedirectResponse
    {
        app(RecordAudit::class)->handle('auth.oidc_failed', properties: ['reason' => $message]);

        if ($isReauthentication) {
            $request->session()->forget(self::REAUTHENTICATION_SESSION_KEY);

            return to_route('password.confirm')->withErrors(['oidc' => $message]);
        }

        return to_route('login')->withErrors(['oidc' => $message]);
    }
}
