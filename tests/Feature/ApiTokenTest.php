<?php

use App\Actions\DataTypes\CreateDataType;
use App\Actions\Tokens\CreatePersonalAccessToken;
use App\Enums\TokenScope;
use App\Models\DataType;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;

function makeToken(User $user, array $attributes = []): string
{
    $attributes += ['name' => 'Test token', 'scope' => TokenScope::Write, 'expires_at' => now()->addDays(30)];

    return app(CreatePersonalAccessToken::class)
        ->handle($user, $attributes['name'], $attributes['scope'], $attributes['expires_at'])
        ->plainText;
}

/** Acts as the user, who has confirmed their password recently. */
function confirmedAs(User $user): TestCase
{
    return test()->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
}

// ---- Token management page

it('requires a login and a recent password confirmation', function () {
    $this->get(route('api-tokens.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('api-tokens.index'))
        ->assertRedirect(route('password.confirm'));

    $this->actingAs(User::factory()->create())
        ->post(route('api-tokens.store'), ['name' => 'x', 'scope' => 'read', 'expires_in' => 30])
        ->assertRedirect(route('password.confirm'));

    expect(PersonalAccessToken::query()->count())->toBe(0);
});

it('shows the token page with a form and an empty state', function () {
    confirmedAs(User::factory()->create())
        ->get(route('api-tokens.index'))
        ->assertOk()
        ->assertSee('Create a token')
        ->assertSee('You have not created any tokens yet.')
        ->assertSee('Read only')
        ->assertSee('Read and write');
});

it('is reachable from the profile page and the account menu', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee(route('api-tokens.index'), false);
});

it('creates a token and shows its value exactly once', function () {
    $user = User::factory()->create();

    $response = confirmedAs($user)->post(route('api-tokens.store'), [
        'name' => '  Reporting script ',
        'scope' => 'write',
        'expires_in' => 90,
    ])->assertRedirect(route('api-tokens.index'));

    $plain = session('new_token');
    $token = $user->apiTokens()->firstOrFail();

    expect($plain)->toStartWith('tdt_')->and(strlen($plain))->toBe(44)
        ->and($token->name)->toBe('Reporting script')
        ->and($token->scope)->toBe(TokenScope::Write)
        ->and($token->expires_at->isSameDay(now()->addDays(90)))->toBeTrue()
        ->and($token->last_used_at)->toBeNull()
        ->and($token->token_hash)->toBe(hash('sha256', $plain));

    // Shown on the next page, but never again.
    $this->get(route('api-tokens.index'))
        ->assertOk()
        ->assertSee($plain)
        ->assertSee('Reporting script')
        ->assertSee('Never used');

    $this->get(route('api-tokens.index'))
        ->assertOk()
        ->assertDontSee($plain)
        ->assertDontSee($token->token_hash)
        ->assertSee('Reporting script');
});

it('validates the new token', function () {
    $user = User::factory()->create();

    confirmedAs($user)->post(route('api-tokens.store'), ['name' => '', 'scope' => 'admin', 'expires_in' => 9999])
        ->assertSessionHasErrors(['name', 'scope', 'expires_in']);

    confirmedAs($user)->post(route('api-tokens.store'), ['name' => str_repeat('a', 101), 'scope' => 'read', 'expires_in' => 30])
        ->assertSessionHasErrors('name');

    expect($user->apiTokens()->count())->toBe(0);
});

it('limits the number of active tokens, not counting expired ones', function () {
    $user = User::factory()->create();

    foreach (range(1, PersonalAccessToken::MAX_ACTIVE_PER_USER) as $number) {
        makeToken($user, ['name' => "Token $number"]);
    }
    makeToken($user, ['name' => 'Old', 'expires_at' => now()->subDay()]);

    confirmedAs($user)->post(route('api-tokens.store'), ['name' => 'One too many', 'scope' => 'read', 'expires_in' => 30])
        ->assertSessionHasErrors('name');

    expect($user->apiTokens()->where('name', 'One too many')->exists())->toBeFalse();

    // Revoking one makes room again.
    $user->apiTokens()->where('name', 'Token 1')->delete();

    confirmedAs($user)->post(route('api-tokens.store'), ['name' => 'Fits now', 'scope' => 'read', 'expires_in' => 30])
        ->assertSessionHasNoErrors();
});

it('lists only the tokens of the signed-in user, with their status', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    makeToken($user, ['name' => 'My reader', 'scope' => TokenScope::Read]);
    makeToken($user, ['name' => 'My old one', 'expires_at' => now()->subDays(2)]);
    makeToken($other, ['name' => 'Their secret token']);

    confirmedAs($user)->get(route('api-tokens.index'))
        ->assertOk()
        ->assertSee('My reader')
        ->assertSee('My old one')
        ->assertSee('Expired')
        ->assertDontSee('Their secret token');
});

it('revokes a token, which then stops working', function () {
    $user = dataTypeReader();
    $plain = makeToken($user);
    $other = makeToken($user, ['name' => 'Keep me']);

    $this->withToken($plain)->getJson('/api/v1/datatypes')->assertOk();

    // The API request left its guard as the default, which a new request in production would not inherit.
    app('auth')->shouldUse('web');

    confirmedAs($user)->delete(route('api-tokens.destroy', $user->apiTokens()->where('name', 'Test token')->firstOrFail()))
        ->assertRedirect(route('api-tokens.index'));

    app('auth')->forgetGuards();
    $this->withToken($plain)->getJson('/api/v1/datatypes')->assertUnauthorized();

    app('auth')->forgetGuards();
    $this->withToken($other)->getJson('/api/v1/datatypes')->assertOk();
});

it('does not let a user revoke the token of somebody else', function () {
    $owner = User::factory()->create();
    makeToken($owner);
    $token = $owner->apiTokens()->firstOrFail();

    confirmedAs(User::factory()->create())
        ->delete(route('api-tokens.destroy', $token))
        ->assertNotFound();

    expect($token->fresh())->not->toBeNull();
});

// ---- Using tokens

it('stops accepting a token once it has expired', function () {
    $user = dataTypeReader();
    $plain = makeToken($user, ['expires_at' => now()->addDay()]);

    $this->withToken($plain)->getJson('/api/v1/datatypes')->assertOk();

    $this->travel(2)->days();
    app('auth')->forgetGuards();

    $this->withToken($plain)->getJson('/api/v1/datatypes')->assertUnauthorized();
});

it('records when a token was last used, at most once every few minutes', function () {
    $user = dataTypeReader();
    $plain = makeToken($user);
    $token = $user->apiTokens()->firstOrFail();

    expect($token->last_used_at)->toBeNull();

    $this->withToken($plain)->getJson('/api/v1/datatypes')->assertOk();
    $firstUse = $token->fresh()->last_used_at;

    expect($firstUse)->not->toBeNull();

    $this->travel(2)->minutes();
    app('auth')->forgetGuards();
    $this->withToken($plain)->getJson('/api/v1/datatypes')->assertOk();

    expect($token->fresh()->last_used_at->equalTo($firstUse))->toBeTrue();

    $this->travel(10)->minutes();
    app('auth')->forgetGuards();
    $this->withToken($plain)->getJson('/api/v1/datatypes')->assertOk();

    expect($token->fresh()->last_used_at->greaterThan($firstUse))->toBeTrue();
});

it('lets read-only tokens read and search but not change anything', function () {
    $admin = userWithRole('Admin');
    $plain = makeToken($admin, ['scope' => TokenScope::Read]);
    $payload = [
        'name' => 'device',
        'display_name' => 'Device',
        'properties' => [['name' => 'serial', 'display_name' => 'Serial', 'storage_type' => 'string', 'control_type' => 'textbox']],
    ];

    $existing = app(CreateDataType::class)->handle(['name' => 'existing', 'display_name' => 'Existing'] + [
        'properties' => $payload['properties'],
    ], null);

    $this->withToken($plain)->getJson('/api/v1/datatypes')->assertOk();
    $this->withToken($plain)->getJson('/api/v1/dataobjects')->assertOk();

    // Even an admin cannot write with a read-only token, and no validation happens first.
    $this->withToken($plain)->postJson('/api/v1/datatypes', $payload)
        ->assertForbidden()
        ->assertJsonPath('message', 'This token is read only.');
    $this->withToken($plain)->postJson('/api/v1/datatypes', [])->assertForbidden();
    $this->withToken($plain)->putJson('/api/v1/datatypes/'.$existing->id, $payload)->assertForbidden();
    $this->withToken($plain)->deleteJson('/api/v1/datatypes/'.$existing->id)->assertForbidden();

    expect(DataType::query()->pluck('name')->all())->toBe(['existing']);
});

it('lets write tokens write, within the permissions of their owner', function () {
    $payload = [
        'name' => 'device',
        'display_name' => 'Device',
        'properties' => [['name' => 'serial', 'display_name' => 'Serial', 'storage_type' => 'string', 'control_type' => 'textbox']],
    ];

    $admin = userWithRole('Admin');
    $this->withToken(makeToken($admin))->postJson('/api/v1/datatypes', $payload)->assertCreated();

    // A write token does not add permissions its owner does not have.
    app('auth')->forgetGuards();
    $reader = userWithRole('ReadOnly');
    $this->withToken(makeToken($reader))->postJson('/api/v1/datatypes', $payload + ['name' => 'other'])->assertForbidden();
});
