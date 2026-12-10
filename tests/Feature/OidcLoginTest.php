<?php

use App\Actions\Oidc\MapGroupsToRoles;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

const OIDC_ISSUER = 'https://idp.example.test/application/o/tdt/';

/**
 * Switch the application to OpenID, with the roles seeded and a fake identity provider.
 *
 * The returned flow holds the state and nonce of the login attempt once oidcBegin() ran,
 * and the token endpoint puts that nonce into the ID token it hands out.
 *
 * @param  array<string, mixed>  $claims  claims for the ID token, overriding the defaults
 * @param  array<string, mixed>  $settings  oidc.* configuration overrides
 */
function oidcFlow(array $claims = [], array $settings = [], bool $withUserInfo = false, int $tokenStatus = 200, int $discoveryStatus = 200): ArrayObject
{
    (new RolesSeeder)->run();

    config([
        'auth.user_source' => 'oidc',
        'oidc.issuer' => OIDC_ISSUER,
        'oidc.client_id' => 'tdt',
        'oidc.client_secret' => 'secret',
        ...collect($settings)->mapWithKeys(fn ($value, $key) => ['oidc.'.$key => $value])->all(),
    ]);

    $flow = new ArrayObject(['state' => null, 'nonce' => null, 'pending' => null]);

    $discovery = [
        'issuer' => OIDC_ISSUER,
        'authorization_endpoint' => 'https://idp.example.test/application/o/authorize/',
        'token_endpoint' => 'https://idp.example.test/application/o/token/',
    ];

    if ($withUserInfo) {
        $discovery['userinfo_endpoint'] = 'https://idp.example.test/application/o/userinfo/';
    }

    Http::fake([
        'idp.example.test/application/o/tdt/.well-known/openid-configuration' => Http::response($discovery, $discoveryStatus),
        'idp.example.test/application/o/token/' => function () use ($flow, $claims, $withUserInfo, $tokenStatus) {
            if ($tokenStatus !== 200) {
                return Http::response(['error' => 'invalid_grant'], $tokenStatus);
            }

            $payload = array_merge([
                'iss' => OIDC_ISSUER,
                'aud' => 'tdt',
                'exp' => time() + 300,
                'nonce' => $flow['nonce'],
                'sub' => 'subject-1',
                'email' => 'ada@example.test',
                'name' => 'Ada Lovelace',
            ], $withUserInfo ? Arr::except($claims, 'groups') : $claims);

            $encode = fn (array $part) => rtrim(strtr(base64_encode(json_encode($part)), '+/', '-_'), '=');

            return Http::response([
                'access_token' => 'access-token',
                'id_token' => $encode(['alg' => 'RS256']).'.'.$encode($payload).'.signature',
            ]);
        },
        'idp.example.test/application/o/userinfo/' => Http::response([
            'sub' => $claims['sub'] ?? 'subject-1',
            'groups' => $claims['groups'] ?? [],
        ]),
    ]);

    return $flow;
}

/**
 * Start a login at the application, like clicking the single sign-on button.
 */
function oidcBegin($test, ArrayObject $flow)
{
    $response = $test->get(route('oidc.redirect'));

    $flow['pending'] = session('oidc.pending');
    $flow['state'] = $flow['pending']['state'] ?? null;
    $flow['nonce'] = $flow['pending']['nonce'] ?? null;

    return $response;
}

/**
 * Come back from the identity provider.
 *
 * @param  array<string, string>  $query  overrides for the callback query string
 */
function oidcCallback($test, ArrayObject $flow, array $query = [])
{
    return $test->withSession(['oidc.pending' => $flow['pending']])
        ->get(route('oidc.callback', array_merge(['state' => $flow['state'], 'code' => 'auth-code'], $query)));
}

describe('starting a login', function () {
    it('sends the user to the provider with a state, nonce and PKCE challenge', function () {
        $flow = oidcFlow();

        $response = oidcBegin($this, $flow);

        $location = $response->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        $response->assertRedirectContains('https://idp.example.test/application/o/authorize/?');

        expect($query)
            ->toMatchArray([
                'response_type' => 'code',
                'client_id' => 'tdt',
                'redirect_uri' => route('oidc.callback'),
                'scope' => 'openid profile email',
                'code_challenge_method' => 'S256',
                'state' => $flow['state'],
                'nonce' => $flow['nonce'],
            ])
            ->and($query['code_challenge'])->not->toBeEmpty();
    });

    it('uses the configured redirect uri and scopes', function () {
        $flow = oidcFlow(settings: [
            'redirect_uri' => 'https://tdt.example.test/auth/oidc/callback',
            'scopes' => 'openid profile email groups',
        ]);

        $response = oidcBegin($this, $flow);

        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        expect($query['redirect_uri'])->toBe('https://tdt.example.test/auth/oidc/callback')
            ->and($query['scope'])->toBe('openid profile email groups');
    });

    it('returns to the login page with an error when single sign-on is not configured', function () {
        oidcFlow(settings: ['client_secret' => null]);

        $this->get(route('oidc.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['oidc' => 'Single sign-on is not configured.']);
    });

    it('returns to the login page with an error when the provider cannot be reached', function () {
        oidcFlow(discoveryStatus: 503);

        $this->get(route('oidc.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['oidc' => 'The identity provider could not be reached.']);
    });
});

describe('the login page', function () {
    it('offers single sign-on instead of the password form', function () {
        oidcFlow(settings: ['label' => 'authentik']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in with authentik')
            ->assertSee(route('oidc.redirect'), false)
            ->assertDontSee('name="password"', false);
    });

    it('keeps the password form as a fallback when local login is enabled', function () {
        oidcFlow(settings: ['local_login' => true]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('oidc.redirect'), false)
            ->assertSee('name="password"', false);
    });

    it('shows the errors of a failed single sign-on', function () {
        oidcFlow();

        $this->withSession(['errors' => (new Illuminate\Support\ViewErrorBag)->put('default', new Illuminate\Support\MessageBag(['oidc' => ['Something went wrong.']]))])
            ->get(route('login'))
            ->assertSee('Something went wrong.');
    });

    it('does not offer single sign-on while accounts are local', function () {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee(route('oidc.redirect'), false)
            ->assertSee('name="password"', false);

        $this->get(route('oidc.redirect'))->assertNotFound();
        $this->get(route('oidc.callback'))->assertNotFound();
    });
});

describe('local credentials under single sign-on', function () {
    it('disables registration, password login and password reset', function () {
        oidcFlow();
        $user = User::factory()->create();

        $this->get(route('register'))->assertNotFound();
        $this->post(route('register'), [])->assertNotFound();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertNotFound();
        $this->get(route('password.request'))->assertNotFound();
        $this->assertGuest();
    });

    it('keeps password login and reset when local login is enabled, but not registration', function () {
        oidcFlow(settings: ['local_login' => true]);
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));
        $this->get(route('password.request'))->assertOk();
        $this->get(route('register'))->assertNotFound();
    });

    it('hides the register links', function () {
        oidcFlow();

        $this->get('/')
            ->assertOk()
            ->assertDontSee(route('register'), false);
    });
});

describe('completing a login', function () {
    it('creates the user, gives the roles of their groups and signs them in', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin', 'Domain Users', 'TDT_Unknown']]);
        oidcBegin($this, $flow);

        $response = oidcCallback($this, $flow);

        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'ada@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        expect($user->name)->toBe('Ada Lovelace')
            ->and($user->oidc_subject)->toBe('subject-1')
            ->and($user->email_verified_at)->not->toBeNull()
            ->and($user->roles->pluck('name')->all())->toBe(['Admin']);
    });

    it('exchanges the code with the client secret and the PKCE verifier', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin']]);
        $response = oidcBegin($this, $flow);
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        oidcCallback($this, $flow);

        Http::assertSent(function (Request $request) use ($query) {
            if ($request->url() !== 'https://idp.example.test/application/o/token/') {
                return false;
            }

            $challenge = rtrim(strtr(base64_encode(hash('sha256', $request['code_verifier'], true)), '+/', '-_'), '=');

            return $request['grant_type'] === 'authorization_code'
                && $request['code'] === 'auth-code'
                && $request['client_id'] === 'tdt'
                && $request['client_secret'] === 'secret'
                && $request['redirect_uri'] === route('oidc.callback')
                && $challenge === $query['code_challenge'];
        });
    });

    it('replaces the roles of a returning user with those of their current groups', function () {
        $flow = oidcFlow(['groups' => ['TDT_ReadOnly'], 'name' => 'Ada King']);
        $user = User::factory()->create(['oidc_subject' => 'subject-1', 'email' => 'ada@example.test']);
        $user->assignRole(['Admin', 'User']);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)->assertRedirect(route('dashboard', absolute: false));

        $user->refresh();

        $this->assertAuthenticatedAs($user);
        expect($user->roles->pluck('name')->all())->toBe(['ReadOnly'])
            ->and($user->name)->toBe('Ada King')
            ->and(User::count())->toBe(1);
    });

    it('takes the groups from the user info endpoint when the token has none', function () {
        $flow = oidcFlow(['groups' => ['TDT_User']], withUserInfo: true);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow);

        expect(User::where('email', 'ada@example.test')->firstOrFail()->roles->pluck('name')->all())->toBe(['User']);
    });

    it('refuses users without a matching group and does not create an account', function () {
        $flow = oidcFlow(['groups' => ['Domain Users']]);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oidc');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ada@example.test']);
    });

    it('gives users without a matching group the default role', function () {
        $flow = oidcFlow(['groups' => []], ['default_role' => 'ReadOnly']);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)->assertRedirect(route('dashboard', absolute: false));

        expect(User::where('email', 'ada@example.test')->firstOrFail()->roles->pluck('name')->all())->toBe(['ReadOnly']);
    });

    it('lets users without a role in when roles are not required', function () {
        $flow = oidcFlow(['groups' => []], ['require_role' => false]);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)->assertRedirect(route('dashboard', absolute: false));

        expect(User::where('email', 'ada@example.test')->firstOrFail()->roles)->toBeEmpty();
    });

    it('does not create accounts when automatic creation is off', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin']], ['auto_create_users' => false]);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oidc');

        $this->assertDatabaseMissing('users', ['email' => 'ada@example.test']);
    });

    it('still signs in already linked users when automatic creation is off', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin']], ['auto_create_users' => false]);
        $user = User::factory()->create(['oidc_subject' => 'subject-1', 'email' => 'ada@example.test']);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    });
});

describe('existing local accounts', function () {
    it('refuses a sign-in that matches the email address of an unlinked local account', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin']]);
        $local = User::factory()->create(['email' => 'ada@example.test']);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oidc');

        $this->assertGuest();
        expect($local->refresh()->oidc_subject)->toBeNull()
            ->and($local->roles)->toBeEmpty();
    });

    it('links the local account with the same email address when linking is enabled', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin']], ['link_by_email' => true]);
        $local = User::factory()->create(['email' => 'ada@example.test']);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($local);
        expect($local->refresh()->oidc_subject)->toBe('subject-1')
            ->and($local->roles->pluck('name')->all())->toBe(['Admin'])
            ->and(User::count())->toBe(1);
    });

    it('never takes over an account that is linked to another identity', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin']], ['link_by_email' => true]);
        $other = User::factory()->create(['email' => 'ada@example.test', 'oidc_subject' => 'someone-else']);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)->assertSessionHasErrors('oidc');

        $this->assertGuest();
        expect($other->refresh()->oidc_subject)->toBe('someone-else');
    });
});

describe('rejected callbacks', function () {
    it('rejects a state that does not match the login attempt', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin']]);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow, ['state' => 'forged'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oidc');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ada@example.test']);
    });

    it('rejects a callback without a started login attempt', function () {
        oidcFlow(['groups' => ['TDT_Admin']]);

        $this->get(route('oidc.callback', ['state' => 'abc', 'code' => 'auth-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oidc');

        $this->assertGuest();
    });

    it('rejects a login attempt that is used twice', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin']]);
        oidcBegin($this, $flow);
        oidcCallback($this, $flow)->assertRedirect(route('dashboard', absolute: false));
        $this->post(route('logout'));

        $this->get(route('oidc.callback', ['state' => $flow['state'], 'code' => 'auth-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oidc');

        $this->assertGuest();
    });

    it('rejects a callback in which the provider reports an error', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin']]);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow, ['error' => 'access_denied'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['oidc' => 'The identity provider refused the sign-in.']);

        $this->assertGuest();
    });

    it('rejects a code the provider does not accept', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin']], tokenStatus: 400);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['oidc' => 'The identity provider did not accept the sign-in.']);

        $this->assertGuest();
    });

    it('rejects an ID token that is not meant for this sign-in', function (array $claims) {
        $flow = oidcFlow(['groups' => ['TDT_Admin'], ...$claims]);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['oidc' => 'The identity provider returned an invalid sign-in.']);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ada@example.test']);
    })->with([
        'another nonce' => [['nonce' => 'replayed']],
        'another audience' => [['aud' => 'another-client']],
        'another issuer' => [['iss' => 'https://evil.example.test/']],
        'expired' => [['exp' => 1000]],
        'without subject' => [['sub' => '']],
    ]);

    it('rejects a sign-in without an email address', function () {
        $flow = oidcFlow(['groups' => ['TDT_Admin'], 'email' => '']);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow)->assertSessionHasErrors('oidc');

        $this->assertGuest();
    });
});

describe('translating groups to roles', function () {
    it('maps groups to the roles named after the prefix', function (array $groups, array $roles, array $settings) {
        (new RolesSeeder)->run();
        config(['oidc.group_prefix' => 'TDT_', ...$settings]);

        expect((new MapGroupsToRoles)->handle($groups))->toBe($roles);
    })->with([
        'exact name' => [['TDT_Admin'], ['Admin'], []],
        'ignores case' => [['tdt_admin'], ['Admin'], []],
        'ignores punctuation in the role name' => [['TDT_Super-Admin', 'TDT_SuperAdmin'], ['Super-Admin'], []],
        'ignores separators in the group name' => [['TDT_Read_Only'], ['ReadOnly'], []],
        'several roles' => [['TDT_User', 'TDT_ReadOnly'], ['User', 'ReadOnly'], []],
        'distinguished name' => [['CN=TDT_Admin,OU=Groups,DC=corp,DC=example'], ['Admin'], []],
        'groups without the prefix' => [['Admin', 'Domain Admins'], [], []],
        'unknown roles are not created' => [['TDT_Auditor'], [], []],
        'non-string values' => [[['TDT_Admin'], 5, null], [], []],
        'no prefix configured' => [['Admin', 'Domain Users'], ['Admin'], ['oidc.group_prefix' => '']],
        'another prefix' => [['TDT_Admin', 'APP-User'], ['User'], ['oidc.group_prefix' => 'APP-']],
    ]);

    it('reads the groups from the configured claim', function () {
        $flow = oidcFlow(['memberOf' => ['TDT_Admin']], ['groups_claim' => 'memberOf']);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow);

        expect(User::where('email', 'ada@example.test')->firstOrFail()->roles->pluck('name')->all())->toBe(['Admin']);
    });

    it('accepts a single group given as a string', function () {
        $flow = oidcFlow(['groups' => 'TDT_Admin']);
        oidcBegin($this, $flow);

        oidcCallback($this, $flow);

        expect(User::where('email', 'ada@example.test')->firstOrFail()->roles->pluck('name')->all())->toBe(['Admin']);
    });
});
