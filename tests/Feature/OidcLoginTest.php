<?php

use App\Actions\Oidc\MapGroupsToRoles;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Switch the application to OpenID, with the roles seeded and the connection configured.
 *
 * @param  array<string, mixed>  $settings  oidc.* configuration overrides
 */
function oidcConfigured(array $settings = []): void
{
    (new RolesSeeder)->run();

    config([
        'auth.user_source' => 'oidc',
        'oidc.local_login' => false,
        'services.openidconnect.base_url' => 'https://idp.example.test/application/o/tdt/',
        'services.openidconnect.client_id' => 'tdt',
        'services.openidconnect.client_secret' => 'secret',
        ...collect($settings)->mapWithKeys(fn ($value, $key) => ['oidc.'.$key => $value])->all(),
    ]);
}

/**
 * The identity the provider vouches for, with its claims.
 *
 * @param  array<string, mixed>  $claims
 */
function oidcIdentity(array $claims = []): SocialiteUser
{
    $claims = array_merge([
        'sub' => 'subject-1',
        'email' => 'ada@example.test',
        'name' => 'Ada Lovelace',
    ], $claims);

    return (new SocialiteUser)
        ->setRaw($claims)
        ->map(['id' => $claims['sub'], 'name' => $claims['name'], 'email' => $claims['email']]);
}

/**
 * Make the provider hand over this identity, and come back from it.
 *
 * @param  array<string, mixed>  $claims
 */
function oidcSignIn($test, array $claims = [])
{
    Socialite::fake('openidconnect', oidcIdentity($claims));

    return $test->get(route('oidc.callback', ['code' => 'auth-code', 'state' => 'state']));
}

describe('starting a login', function () {
    it('sends the user to the identity provider', function () {
        oidcConfigured();
        Socialite::fake('openidconnect');

        $this->get(route('oidc.redirect'))->assertRedirect();
    });

    it('returns to the login page with an error when single sign-on is not configured', function () {
        oidcConfigured();
        config(['services.openidconnect.client_secret' => null]);

        $this->get(route('oidc.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['oidc' => 'Single sign-on is not configured.']);
    });

    it('returns to the login page with an error when the provider cannot be reached', function () {
        oidcConfigured();
        $driver = Mockery::mock();
        $driver->shouldReceive('redirect')->andThrow(new RuntimeException('connection refused'));
        Socialite::shouldReceive('driver')->with('openidconnect')->andReturn($driver);

        $this->get(route('oidc.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['oidc' => 'The identity provider could not be reached.']);
    });
});

describe('reauthenticating for sensitive actions', function () {
    it('offers SSO reauthentication instead of a password form to linked users', function () {
        oidcConfigured();
        $user = User::factory()->create(['oidc_subject' => 'subject-1']);

        $this->actingAs($user)
            ->get(route('api-tokens.index'))
            ->assertRedirect(route('password.confirm'));

        $this->get(route('password.confirm'))
            ->assertOk()
            ->assertSee(route('oidc.reauthenticate'), false)
            ->assertDontSee('name="password"', false);
    });

    it('requests a fresh authentication from the identity provider', function () {
        oidcConfigured();
        $user = User::factory()->create(['oidc_subject' => 'subject-1']);
        $driver = Mockery::mock();
        $driver->shouldReceive('with')
            ->once()
            ->with(['max_age' => 0, 'prompt' => 'login'])
            ->andReturnSelf();
        $driver->shouldReceive('redirect')
            ->once()
            ->andReturn(new RedirectResponse('https://idp.example.test/authorize'));
        Socialite::shouldReceive('driver')->with('openidconnect')->andReturn($driver);

        $this->actingAs($user)
            ->get(route('oidc.reauthenticate'))
            ->assertRedirect('https://idp.example.test/authorize');
    });

    it('confirms the original user after a recent SSO authentication', function () {
        oidcConfigured();
        $user = User::factory()->create(['oidc_subject' => 'subject-1']);
        Socialite::fake('openidconnect', oidcIdentity(['auth_time' => now()->getTimestamp()]));

        $this->actingAs($user)
            ->get(route('api-tokens.index'))
            ->assertRedirect(route('password.confirm'));

        $this->get(route('oidc.reauthenticate'))
            ->assertRedirect('https://socialite.fake/openidconnect/authorize');

        $this->get(route('oidc.callback', ['code' => 'auth-code', 'state' => 'state']))
            ->assertRedirect(route('api-tokens.index'))
            ->assertSessionHas('auth.password_confirmed_at');

        $this->get(route('api-tokens.index'))->assertOk();
    });

    it('rejects SSO reauthentication without a recent authentication time', function () {
        oidcConfigured();
        $user = User::factory()->create(['oidc_subject' => 'subject-1']);
        Socialite::fake('openidconnect', oidcIdentity());

        $this->actingAs($user)->get(route('oidc.reauthenticate'));

        $this->get(route('oidc.callback', ['code' => 'auth-code', 'state' => 'state']))
            ->assertRedirect(route('password.confirm'))
            ->assertSessionHasErrors('oidc');

        $this->get(route('api-tokens.index'))->assertRedirect(route('password.confirm'));
    });

    it('rejects SSO reauthentication when the provider authenticates a different user', function () {
        oidcConfigured();
        $user = User::factory()->create(['oidc_subject' => 'subject-1']);
        Socialite::fake('openidconnect', oidcIdentity([
            'sub' => 'subject-2',
            'auth_time' => now()->getTimestamp(),
        ]));

        $this->actingAs($user)->get(route('oidc.reauthenticate'));

        $this->get(route('oidc.callback', ['code' => 'auth-code', 'state' => 'state']))
            ->assertRedirect(route('password.confirm'))
            ->assertSessionHasErrors('oidc');

        $this->get(route('api-tokens.index'))->assertRedirect(route('password.confirm'));
    });

    it('rejects SSO reauthentication when its authentication time is too old', function () {
        oidcConfigured();
        $user = User::factory()->create(['oidc_subject' => 'subject-1']);
        Socialite::fake('openidconnect', oidcIdentity(['auth_time' => now()->getTimestamp()]));

        $this->actingAs($user)->get(route('oidc.reauthenticate'));
        $this->travel(6)->minutes();

        $this->get(route('oidc.callback', ['code' => 'auth-code', 'state' => 'state']))
            ->assertRedirect(route('password.confirm'))
            ->assertSessionHasErrors('oidc');

        $this->get(route('api-tokens.index'))->assertRedirect(route('password.confirm'));
    });
});

describe('the login page', function () {
    it('offers single sign-on instead of the password form', function () {
        oidcConfigured(['label' => 'authentik']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in with authentik')
            ->assertSee(route('oidc.redirect'), false)
            ->assertDontSee('name="password"', false);
    });

    it('keeps the password form as a fallback when local login is enabled', function () {
        oidcConfigured(['local_login' => true]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('oidc.redirect'), false)
            ->assertSee('name="password"', false);
    });

    it('shows why a single sign-on failed', function () {
        oidcConfigured();
        config(['services.openidconnect.client_secret' => null]);

        $this->followingRedirects()
            ->get(route('oidc.redirect'))
            ->assertOk()
            ->assertSee('Single sign-on is not configured.');
    });

    it('does not offer single sign-on while accounts are local', function () {
        config(['auth.user_source' => 'local']);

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
        oidcConfigured();
        $user = User::factory()->create();

        $this->get(route('register'))->assertNotFound();
        $this->post(route('register'), [])->assertNotFound();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertNotFound();
        $this->get(route('password.request'))->assertNotFound();
        $this->assertGuest();
    });

    it('keeps password login and reset when local login is enabled, but not registration', function () {
        oidcConfigured(['local_login' => true]);
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));
        $this->get(route('password.request'))->assertOk();
        $this->get(route('register'))->assertNotFound();
    });

    it('hides the register links', function () {
        oidcConfigured();

        $this->get('/')
            ->assertOk()
            ->assertDontSee(route('register'), false);
    });
});

describe('completing a login', function () {
    it('creates the user, gives the roles of their groups and signs them in', function () {
        oidcConfigured();

        oidcSignIn($this, ['groups' => ['TDT_Admin', 'Domain Users', 'TDT_Unknown']])
            ->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'ada@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        expect($user->name)->toBe('Ada Lovelace')
            ->and($user->oidc_subject)->toBe('subject-1')
            ->and($user->email_verified_at)->not->toBeNull()
            ->and($user->roles->pluck('name')->all())->toBe(['Admin']);
    });

    it('records the time of the sign-in', function () {
        oidcConfigured();
        $this->freezeTime();

        oidcSignIn($this, ['groups' => ['TDT_Admin']]);

        expect(User::where('email', 'ada@example.test')->firstOrFail()->last_login_at->toDateTimeString())
            ->toBe(now()->toDateTimeString());
    });

    it('replaces the roles of a returning user with those of their current groups', function () {
        oidcConfigured();
        $user = User::factory()->create(['oidc_subject' => 'subject-1', 'email' => 'ada@example.test']);
        $user->assignRole(['Admin', 'User']);

        oidcSignIn($this, ['groups' => ['TDT_ReadOnly'], 'name' => 'Ada King'])
            ->assertRedirect(route('dashboard', absolute: false));

        $user->refresh();

        $this->assertAuthenticatedAs($user);
        expect($user->roles->pluck('name')->all())->toBe(['ReadOnly'])
            ->and($user->name)->toBe('Ada King')
            ->and(User::count())->toBe(1);
    });

    it('refuses users without a matching group and does not create an account', function () {
        oidcConfigured();

        oidcSignIn($this, ['groups' => ['Domain Users']])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oidc');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ada@example.test']);
    });

    it('gives users without a matching group the default role', function () {
        oidcConfigured(['default_role' => 'ReadOnly']);

        oidcSignIn($this, ['groups' => []])->assertRedirect(route('dashboard', absolute: false));

        expect(User::where('email', 'ada@example.test')->firstOrFail()->roles->pluck('name')->all())->toBe(['ReadOnly']);
    });

    it('lets users without a role in when roles are not required', function () {
        oidcConfigured(['require_role' => false]);

        oidcSignIn($this, ['groups' => []])->assertRedirect(route('dashboard', absolute: false));

        expect(User::where('email', 'ada@example.test')->firstOrFail()->roles)->toBeEmpty();
    });

    it('does not create accounts when automatic creation is off', function () {
        oidcConfigured(['auto_create_users' => false]);

        oidcSignIn($this, ['groups' => ['TDT_Admin']])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oidc');

        $this->assertDatabaseMissing('users', ['email' => 'ada@example.test']);
    });

    it('still signs in already linked users when automatic creation is off', function () {
        oidcConfigured(['auto_create_users' => false]);
        $user = User::factory()->create(['oidc_subject' => 'subject-1', 'email' => 'ada@example.test']);

        oidcSignIn($this, ['groups' => ['TDT_Admin']])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    });

    it('rejects a sign-in without an email address', function () {
        oidcConfigured();

        oidcSignIn($this, ['groups' => ['TDT_Admin'], 'email' => ''])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oidc');

        $this->assertGuest();
    });
});

describe('failed callbacks', function () {
    it('returns to the login page when the provider reports an error', function () {
        oidcConfigured();

        $this->get(route('oidc.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['oidc' => 'The identity provider refused the sign-in.']);

        $this->assertGuest();
    });

    it('returns to the login page when the sign-in cannot be validated', function () {
        oidcConfigured();
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('openidconnect')->andReturn($driver);

        $this->get(route('oidc.callback', ['code' => 'auth-code', 'state' => 'forged']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['oidc' => 'The identity provider did not accept the sign-in.']);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ada@example.test']);
    });
});

describe('existing local accounts', function () {
    it('refuses a sign-in that matches the email address of an unlinked local account', function () {
        oidcConfigured();
        $local = User::factory()->create(['email' => 'ada@example.test']);

        oidcSignIn($this, ['groups' => ['TDT_Admin']])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oidc');

        $this->assertGuest();
        expect($local->refresh()->oidc_subject)->toBeNull()
            ->and($local->roles)->toBeEmpty();
    });

    it('links the local account with the same email address when linking is enabled', function () {
        oidcConfigured(['link_by_email' => true]);
        $local = User::factory()->create(['email' => 'ada@example.test']);

        oidcSignIn($this, ['groups' => ['TDT_Admin']])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($local);
        expect($local->refresh()->oidc_subject)->toBe('subject-1')
            ->and($local->roles->pluck('name')->all())->toBe(['Admin'])
            ->and(User::count())->toBe(1);
    });

    it('never takes over an account that is linked to another identity', function () {
        oidcConfigured(['link_by_email' => true]);
        $other = User::factory()->create(['email' => 'ada@example.test', 'oidc_subject' => 'someone-else']);

        oidcSignIn($this, ['groups' => ['TDT_Admin']])->assertSessionHasErrors('oidc');

        $this->assertGuest();
        expect($other->refresh()->oidc_subject)->toBe('someone-else');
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
        oidcConfigured(['groups_claim' => 'memberOf']);

        oidcSignIn($this, ['memberOf' => ['TDT_Admin']]);

        expect(User::where('email', 'ada@example.test')->firstOrFail()->roles->pluck('name')->all())->toBe(['Admin']);
    });

    it('accepts a single group given as a string', function () {
        oidcConfigured();

        oidcSignIn($this, ['groups' => 'TDT_Admin']);

        expect(User::where('email', 'ada@example.test')->firstOrFail()->roles->pluck('name')->all())->toBe(['Admin']);
    });
});
