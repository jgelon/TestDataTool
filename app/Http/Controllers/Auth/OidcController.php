<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Audit\RecordAudit;
use App\Actions\Oidc\CompleteOidcLogin;
use App\Actions\Oidc\OidcLoginException;
use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class OidcController extends Controller
{
    private const DRIVER = 'openidconnect';

    /**
     * Send the user to the identity provider.
     */
    public function redirect(): RedirectResponse
    {
        try {
            $this->ensureConfigured();

            return Socialite::driver(self::DRIVER)->redirect();
        } catch (OidcLoginException $exception) {
            return $this->failed($exception->getMessage());
        } catch (Exception $exception) {
            report($exception);

            return $this->failed(__('The identity provider could not be reached.'));
        }
    }

    /**
     * Handle the return of the user from the identity provider.
     */
    public function callback(Request $request, CompleteOidcLogin $completeOidcLogin): RedirectResponse
    {
        if ($request->query->has('error')) {
            return $this->failed(__('The identity provider refused the sign-in.'));
        }

        try {
            $this->ensureConfigured();

            $user = $completeOidcLogin->handle(Socialite::driver(self::DRIVER)->user());
        } catch (OidcLoginException $exception) {
            return $this->failed($exception->getMessage());
        } catch (Exception $exception) {
            report($exception);

            return $this->failed(__('The identity provider did not accept the sign-in.'));
        }

        Auth::login($user);

        $request->session()->regenerate();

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

    private function failed(string $message): RedirectResponse
    {
        app(RecordAudit::class)->handle('auth.oidc_failed', properties: ['reason' => $message]);

        return to_route('login')->withErrors(['oidc' => $message]);
    }
}
