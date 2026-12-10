<?php

namespace App\Actions\Oidc;

use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class DiscoverOidcProvider
{
    /**
     * Read the endpoints of the configured provider from its discovery document.
     *
     * @return array<string, mixed>
     *
     * @throws OidcLoginException
     * @throws HttpClientException
     */
    public function handle(): array
    {
        $issuer = rtrim((string) config('oidc.issuer'), '/');

        if ($issuer === '' || blank(config('oidc.client_id')) || blank(config('oidc.client_secret'))) {
            throw new OidcLoginException(__('Single sign-on is not configured.'));
        }

        if (app()->isProduction() && ! str_starts_with($issuer, 'https://')) {
            throw new OidcLoginException(__('Single sign-on requires an https issuer.'));
        }

        $cacheKey = 'oidc.discovery.'.sha1($issuer);

        $document = Cache::remember(
            $cacheKey,
            (int) config('oidc.discovery_cache_seconds'),
            fn (): array => (array) Http::timeout(10)
                ->acceptJson()
                ->get($issuer.'/.well-known/openid-configuration')
                ->throw()
                ->json(),
        );

        $complete = isset($document['authorization_endpoint'], $document['token_endpoint'], $document['issuer'])
            && rtrim((string) $document['issuer'], '/') === $issuer;

        if (! $complete) {
            Cache::forget($cacheKey);

            throw new OidcLoginException(__('The identity provider returned an unusable configuration.'));
        }

        return $document;
    }
}
