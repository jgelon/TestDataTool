<?php

namespace App\Actions\Oidc;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class CompleteOidcLogin
{
    public function __construct(
        private readonly DiscoverOidcProvider $discoverOidcProvider,
        private readonly MapGroupsToRoles $mapGroupsToRoles,
    ) {}

    /**
     * Finish a login: check the callback, fetch the identity of the user from the provider,
     * and bring the local account and its roles in line with it.
     *
     * @param  array<string, mixed>  $callback  query parameters of the callback request
     *
     * @throws OidcLoginException
     * @throws HttpClientException
     */
    public function handle(Session $session, array $callback): User
    {
        $pending = $session->pull('oidc.pending');

        if (isset($callback['error'])) {
            throw new OidcLoginException(__('The identity provider refused the sign-in.'));
        }

        if (! is_array($pending)
            || ! is_string($callback['state'] ?? null)
            || ! hash_equals($pending['state'], $callback['state'])
            || ! is_string($callback['code'] ?? null)
        ) {
            throw new OidcLoginException(__('The sign-in attempt is invalid or has expired. Please try again.'));
        }

        $provider = $this->discoverOidcProvider->handle();
        $tokens = $this->exchangeCode($provider, $callback['code'], $pending['code_verifier']);
        $claims = $this->claims($provider, $tokens, $pending['nonce']);

        $roles = $this->rolesFor($claims);

        if ($roles === [] && config('oidc.require_role')) {
            throw new OidcLoginException(__('Your account has no access to this application. Ask an administrator to add you to a group.'));
        }

        return DB::transaction(function () use ($claims, $roles): User {
            $user = $this->resolveUser($claims);
            $user->syncRoles($roles);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $provider
     * @return array<string, mixed>
     *
     * @throws OidcLoginException
     */
    private function exchangeCode(array $provider, string $code, string $codeVerifier): array
    {
        $response = Http::asForm()->timeout(10)->acceptJson()->post($provider['token_endpoint'], [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => StartOidcLogin::redirectUri(),
            'client_id' => config('oidc.client_id'),
            'client_secret' => config('oidc.client_secret'),
            'code_verifier' => $codeVerifier,
        ]);

        if ($response->failed() || ! is_string($response->json('id_token'))) {
            throw new OidcLoginException(__('The identity provider did not accept the sign-in.'));
        }

        return $response->json();
    }

    /**
     * The ID token is received straight from the token endpoint over TLS, so its signature
     * does not need checking (OpenID Connect Core 3.1.3.7); its contents still do.
     * The user info endpoint, when available, adds claims that are not in the token.
     *
     * @param  array<string, mixed>  $provider
     * @param  array<string, mixed>  $tokens
     * @return array<string, mixed>
     *
     * @throws OidcLoginException
     */
    private function claims(array $provider, array $tokens, string $nonce): array
    {
        $claims = $this->decodeIdToken($tokens['id_token']);

        $audience = Arr::wrap($claims['aud'] ?? []);

        if (rtrim((string) ($claims['iss'] ?? ''), '/') !== rtrim((string) $provider['issuer'], '/')
            || ! in_array(config('oidc.client_id'), $audience, true)
            || (int) ($claims['exp'] ?? 0) < now()->subMinute()->getTimestamp()
            || ! hash_equals($nonce, (string) ($claims['nonce'] ?? ''))
            || ! is_string($claims['sub'] ?? null)
            || $claims['sub'] === ''
        ) {
            throw new OidcLoginException(__('The identity provider returned an invalid sign-in.'));
        }

        if (isset($provider['userinfo_endpoint']) && is_string($tokens['access_token'] ?? null)) {
            $userInfo = Http::withToken($tokens['access_token'])
                ->timeout(10)
                ->acceptJson()
                ->get($provider['userinfo_endpoint']);

            if ($userInfo->successful() && $userInfo->json('sub') === $claims['sub']) {
                $claims = array_merge($claims, $userInfo->json());
            }
        }

        return $claims;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws OidcLoginException
     */
    private function decodeIdToken(string $idToken): array
    {
        $parts = explode('.', $idToken);
        $payload = count($parts) === 3 ? base64_decode(strtr($parts[1], '-_', '+/'), true) : false;
        $claims = $payload === false ? null : json_decode($payload, true);

        if (! is_array($claims)) {
            throw new OidcLoginException(__('The identity provider returned an invalid sign-in.'));
        }

        return $claims;
    }

    /**
     * @param  array<string, mixed>  $claims
     * @return list<string>
     */
    private function rolesFor(array $claims): array
    {
        $roles = $this->mapGroupsToRoles->handle(Arr::wrap($claims[config('oidc.groups_claim')] ?? []));

        $defaultRole = config('oidc.default_role');

        if ($roles === [] && filled($defaultRole)) {
            $roles = Role::query()
                ->where('guard_name', config('auth.defaults.guard'))
                ->where('name', $defaultRole)
                ->pluck('name')
                ->all();
        }

        return $roles;
    }

    /**
     * @param  array<string, mixed>  $claims
     *
     * @throws OidcLoginException
     */
    private function resolveUser(array $claims): User
    {
        $subject = $claims['sub'];
        $email = is_string($claims['email'] ?? null) ? strtolower(trim($claims['email'])) : '';
        $name = (string) ($claims['name'] ?? $claims['preferred_username'] ?? $email);

        if ($email === '') {
            throw new OidcLoginException(__('The identity provider did not share an email address.'));
        }

        $user = User::query()->where('oidc_subject', $subject)->first();

        if ($user === null) {
            $user = $this->userToLink($email, $subject);
        }

        if ($user === null) {
            if (! config('oidc.auto_create_users')) {
                throw new OidcLoginException(__('No account exists for you in this application.'));
            }

            $user = (new User)->forceFill([
                'password' => Str::random(64),
                'email_verified_at' => now(),
            ]);
        }

        $emailTaken = $user->exists
            && User::query()->where('email', $email)->whereKeyNot($user->getKey())->exists();

        if ($emailTaken) {
            throw new OidcLoginException(__('Another account already uses your email address.'));
        }

        $user->forceFill([
            'oidc_subject' => $subject,
            'name' => $name !== '' ? $name : $email,
            'email' => $email,
        ])->save();

        return $user;
    }

    /**
     * An existing local account the first sign-in may take over, when linking by email is allowed.
     *
     * @throws OidcLoginException
     */
    private function userToLink(string $email, string $subject): ?User
    {
        $existing = User::query()->where('email', $email)->first();

        if ($existing === null) {
            return null;
        }

        if (! config('oidc.link_by_email') || $existing->oidc_subject !== null) {
            throw new OidcLoginException(__('Another account already uses your email address.'));
        }

        return $existing;
    }
}
