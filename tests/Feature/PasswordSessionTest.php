<?php

use App\Actions\Tokens\CreatePersonalAccessToken;
use App\Enums\TokenScope;
use App\Models\User;
use Illuminate\Support\Facades\Password;

/** Sign in through the form, so the session is a real one. */
function signIn(User $user): void
{
    test()->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
}

/** Every request in a test shares one application, so make it look the user up again. */
function nextRequest(): void
{
    app('auth')->forgetGuards();
}

it('ends a browser session once the password has been changed elsewhere', function () {
    $user = User::factory()->create();
    signIn($user);
    nextRequest();
    $this->get(route('dashboard'))->assertOk();

    User::findOrFail($user->id)->update(['password' => 'N3w!Passw0rd-x']);
    nextRequest();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('ends a browser session after a forgotten password reset', function () {
    $user = User::factory()->create();
    signIn($user);
    $session = session()->all();
    $token = Password::createToken($user);

    // The reset happens in another browser, which is not signed in.
    $this->flushSession();
    nextRequest();
    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'N3w!Passw0rd-x',
        'password_confirmation' => 'N3w!Passw0rd-x',
    ])->assertSessionHasNoErrors();

    nextRequest();
    $this->withSession($session)->get(route('dashboard'))->assertRedirect(route('login'));
});

it('keeps the session in which you change your own password', function () {
    $user = User::factory()->create();
    signIn($user);
    nextRequest();

    $this->put(route('password.update'), [
        'current_password' => 'password',
        'password' => 'N3w!Passw0rd-x',
        'password_confirmation' => 'N3w!Passw0rd-x',
    ])->assertSessionHasNoErrors();
    nextRequest();

    $this->get(route('dashboard'))->assertOk();
});

it('keeps your session when you set your own password in user management', function () {
    $admin = adminUser();
    signIn($admin);
    nextRequest();

    $this->put(route('users.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'password' => 'N3w!Passw0rd-x',
        'password_confirmation' => 'N3w!Passw0rd-x',
    ])->assertSessionHasNoErrors();
    nextRequest();

    $this->get(route('dashboard'))->assertOk();
});

it('keeps api tokens working when you change your own password', function () {
    $user = User::factory()->create();
    app(CreatePersonalAccessToken::class)->handle($user, 'CI', TokenScope::Write, now()->addDay());
    signIn($user);
    nextRequest();

    $this->put(route('password.update'), [
        'current_password' => 'password',
        'password' => 'N3w!Passw0rd-x',
        'password_confirmation' => 'N3w!Passw0rd-x',
    ])->assertSessionHasNoErrors();

    expect($user->apiTokens()->count())->toBe(1);
});

it('keeps api tokens when an administrator resets a password', function () {
    $admin = adminUser();
    $target = userWithRole('User');
    app(CreatePersonalAccessToken::class)->handle($target, 'CI', TokenScope::Write, now()->addDay());

    $this->actingAs($admin)->put(route('users.update', $target), [
        'name' => $target->name,
        'email' => $target->email,
        'roles' => ['User'],
        'password' => 'N3w!Passw0rd-x',
        'password_confirmation' => 'N3w!Passw0rd-x',
    ])->assertSessionHasNoErrors();

    expect($target->apiTokens()->count())->toBe(1);
});
