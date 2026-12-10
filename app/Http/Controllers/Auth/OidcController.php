<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Oidc\CompleteOidcLogin;
use App\Actions\Oidc\OidcLoginException;
use App\Actions\Oidc\StartOidcLogin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OidcController extends Controller
{
    /**
     * Send the user to the identity provider.
     */
    public function redirect(Request $request, StartOidcLogin $startOidcLogin): RedirectResponse
    {
        try {
            return redirect()->away($startOidcLogin->handle($request->session()));
        } catch (OidcLoginException $exception) {
            return $this->failed($exception->getMessage());
        } catch (HttpClientException $exception) {
            report($exception);

            return $this->failed(__('The identity provider could not be reached.'));
        }
    }

    /**
     * Handle the return of the user from the identity provider.
     */
    public function callback(Request $request, CompleteOidcLogin $completeOidcLogin): RedirectResponse
    {
        try {
            $user = $completeOidcLogin->handle($request->session(), $request->query());
        } catch (OidcLoginException $exception) {
            return $this->failed($exception->getMessage());
        } catch (HttpClientException $exception) {
            report($exception);

            return $this->failed(__('The identity provider could not be reached.'));
        }

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function failed(string $message): RedirectResponse
    {
        return to_route('login')->withErrors(['oidc' => $message]);
    }
}
