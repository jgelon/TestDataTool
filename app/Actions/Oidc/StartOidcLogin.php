<?php

namespace App\Actions\Oidc;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

class StartOidcLogin
{
    public function __construct(private readonly DiscoverOidcProvider $discoverOidcProvider) {}

    /**
     * Remember the one-time values of this attempt in the session and build the
     * URL of the provider's login page (authorization code flow with PKCE).
     *
     * @throws OidcLoginException
     */
    public function handle(Session $session): string
    {
        $provider = $this->discoverOidcProvider->handle();

        $state = Str::random(40);
        $nonce = Str::random(40);
        $codeVerifier = Str::random(64);

        $session->put('oidc.pending', [
            'state' => $state,
            'nonce' => $nonce,
            'code_verifier' => $codeVerifier,
        ]);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => config('oidc.client_id'),
            'redirect_uri' => self::redirectUri(),
            'scope' => config('oidc.scopes'),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);

        $separator = str_contains($provider['authorization_endpoint'], '?') ? '&' : '?';

        return $provider['authorization_endpoint'].$separator.$query;
    }

    public static function redirectUri(): string
    {
        return config('oidc.redirect_uri') ?: route('oidc.callback');
    }
}
