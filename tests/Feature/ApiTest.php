<?php

use App\Actions\DataObjects\CreateDataObject;
use App\Actions\DataTypes\CreateDataType;
use App\Actions\Tokens\CreatePersonalAccessToken;
use App\Enums\TokenScope;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function apiTokenFor(User $user, TokenScope $scope = TokenScope::Write): string
{
    return app(CreatePersonalAccessToken::class)
        ->handle($user, 'Test token', $scope, now()->addDays(30))
        ->plainText;
}

/**
 * The guard remembers the user it resolved, which is fine in production (one
 * request per app instance) but would leak between requests inside one test.
 */
function apiAs(User $user): \Illuminate\Foundation\Testing\TestCase
{
    app('auth')->forgetGuards();

    return test()->withToken(apiTokenFor($user));
}

function apiPersonPayload(array $overrides = []): array
{
    return [
        'name' => 'person',
        'display_name' => 'Person',
        'properties' => [
            ['name' => 'full_name', 'display_name' => 'Full name', 'storage_type' => 'string', 'control_type' => 'textbox', 'masked' => true],
            ['name' => 'active', 'display_name' => 'Is active', 'storage_type' => 'boolean', 'control_type' => 'checkbox'],
            ['name' => 'country', 'display_name' => 'Country', 'storage_type' => 'string', 'control_type' => 'dropdown', 'options' => ['Netherlands', 'Belgium']],
        ],
        ...$overrides,
    ];
}

function makeApiPerson(): DataType
{
    return app(CreateDataType::class)->handle(apiPersonPayload(), null);
}

// ---- Authentication

it('rejects requests without a valid bearer token', function () {
    $user = User::factory()->create();
    $token = apiTokenFor($user);

    $this->getJson('/api/v1/datatypes')->assertUnauthorized();
    $this->withToken('not-a-real-token')->getJson('/api/v1/datatypes')->assertUnauthorized();

    // The stored hash is not a token, and tokens are not accepted in the URL.
    $this->withToken($user->apiTokens()->firstOrFail()->token_hash)->getJson('/api/v1/datatypes')->assertUnauthorized();
    $this->getJson('/api/v1/datatypes?api_token='.$token)->assertUnauthorized();

    $this->withToken($token)->getJson('/api/v1/datatypes')->assertOk();
});

it('answers api errors with json even without an Accept header', function () {
    $this->get('/api/v1/datatypes')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

it('does not let a web session use the api', function () {
    $this->actingAs(User::factory()->create())
        ->getJson('/api/v1/datatypes')
        ->assertUnauthorized();
});

it('stores only a hash of the token and never serialises it', function () {
    $user = User::factory()->create();
    $token = apiTokenFor($user);
    $stored = $user->apiTokens()->firstOrFail();

    expect($stored->token_hash)->toBe(hash('sha256', $token))
        ->and($stored->toArray())->not->toHaveKey('token_hash')
        ->and(DB::table('personal_access_tokens')->where('token_hash', $token)->exists())->toBeFalse();
});

it('allows several tokens at once and revoking one leaves the others working', function () {
    $user = User::factory()->create();
    $first = apiTokenFor($user);
    $second = apiTokenFor($user);

    $this->withToken($first)->getJson('/api/v1/datatypes')->assertOk();
    app('auth')->forgetGuards();
    $this->withToken($second)->getJson('/api/v1/datatypes')->assertOk();

    $user->apiTokens()->where('token_hash', hash('sha256', $first))->delete();
    app('auth')->forgetGuards();

    $this->withToken($first)->getJson('/api/v1/datatypes')->assertUnauthorized();
    app('auth')->forgetGuards();
    $this->withToken($second)->getJson('/api/v1/datatypes')->assertOk();
});

it('creates a token with the artisan command', function () {
    $user = User::factory()->create();

    $this->artisan('api:token', ['email' => $user->email, '--name' => 'CI', '--scope' => 'read', '--days' => 10])
        ->expectsOutputToContain('New read token for '.$user->email)
        ->assertSuccessful();

    $token = $user->apiTokens()->firstOrFail();

    expect($token->name)->toBe('CI')
        ->and($token->scope)->toBe(TokenScope::Read)
        ->and($token->expires_at->isSameDay(now()->addDays(10)))->toBeTrue();

    $this->artisan('api:token', ['email' => $user->email, '--scope' => 'admin'])->assertFailed();
    $this->artisan('api:token', ['email' => $user->email, '--days' => 400])->assertFailed();
    $this->artisan('api:token', ['email' => 'nobody@example.com'])->assertFailed();

    expect($user->apiTokens()->count())->toBe(1);
});

it('revokes all tokens of a user with the artisan command', function () {
    $user = User::factory()->create();
    $token = apiTokenFor($user);
    apiTokenFor($user);

    $this->artisan('api:token', ['email' => $user->email, '--revoke' => true])->assertSuccessful();

    expect($user->apiTokens()->count())->toBe(0);

    $this->withToken($token)->getJson('/api/v1/datatypes')->assertUnauthorized();
});

// ---- Data types

it('lists and shows data types with their properties', function () {
    $dataType = makeApiPerson();
    $user = User::factory()->create();

    apiAs($user)->getJson('/api/v1/datatypes')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'person')
        ->assertJsonPath('data.0.properties.0.name', 'full_name')
        ->assertJsonPath('data.0.properties.2.options', ['Netherlands', 'Belgium'])
        ->assertJsonPath('data.0.properties.1.storage_type', 'boolean');

    apiAs($user)->getJson('/api/v1/datatypes/'.$dataType->id)
        ->assertOk()
        ->assertJsonPath('data.display_name', 'Person')
        ->assertJsonCount(3, 'data.properties');

    apiAs($user)->getJson('/api/v1/datatypes/9999')->assertNotFound();
});

it('creates, updates and deletes data types with the right permissions', function () {
    $admin = userWithRole('Admin');

    $created = apiAs($admin)->postJson('/api/v1/datatypes', apiPersonPayload())
        ->assertCreated()
        ->assertJsonPath('data.name', 'person')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonCount(3, 'data.properties');

    $id = $created->json('data.id');

    expect(DataType::query()->findOrFail($id)->created_by)->toBe($admin->id);

    $propertyId = $created->json('data.properties.0.id');

    apiAs($admin)->putJson('/api/v1/datatypes/'.$id, apiPersonPayload([
        'display_name' => 'Human',
        'properties' => [
            ['id' => $propertyId, 'name' => 'full_name', 'display_name' => 'Name', 'storage_type' => 'string', 'control_type' => 'textbox'],
        ],
    ]))
        ->assertOk()
        ->assertJsonPath('data.display_name', 'Human')
        ->assertJsonCount(1, 'data.properties')
        ->assertJsonPath('data.properties.0.display_name', 'Name');

    apiAs($admin)->deleteJson('/api/v1/datatypes/'.$id)->assertNoContent();
    expect(DataType::query()->count())->toBe(0);
});

it('refuses data type changes for users without the permission', function () {
    $dataType = makeApiPerson();
    $user = userWithRole('User');

    apiAs($user)->postJson('/api/v1/datatypes', apiPersonPayload(['name' => 'other']))->assertForbidden();
    apiAs($user)->putJson('/api/v1/datatypes/'.$dataType->id, apiPersonPayload())->assertForbidden();
    apiAs($user)->deleteJson('/api/v1/datatypes/'.$dataType->id)->assertForbidden();

    // Permission is checked before the body is validated.
    apiAs($user)->postJson('/api/v1/datatypes', [])->assertForbidden();

    expect(DataType::query()->count())->toBe(1);
});

it('returns validation errors as json, also without an Accept header', function () {
    $admin = userWithRole('Admin');

    apiAs($admin)->post('/api/v1/datatypes', ['name' => 'not valid!', 'properties' => []])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'display_name', 'properties']);
});

// ---- Data objects

it('creates, shows and updates data objects', function () {
    $dataType = makeApiPerson();
    $admin = userWithRole('Admin');

    $created = apiAs($admin)->postJson('/api/v1/dataobjects', [
        'data_type_id' => $dataType->id,
        'display_name' => 'Avery',
        'data' => ['full_name' => 'Avery Jansen', 'active' => true, 'country' => 'Netherlands'],
    ])
        ->assertCreated()
        ->assertJsonPath('data.display_name', 'Avery')
        ->assertJsonPath('data.data.full_name', 'Avery Jansen')
        ->assertJsonPath('data.data.active', true);

    $id = $created->json('data.id');

    expect(DataObject::query()->findOrFail($id)->created_by)->toBe($admin->id);

    apiAs($admin)->putJson('/api/v1/dataobjects/'.$id, [
        'display_name' => 'Avery J.',
        'data' => ['full_name' => 'Avery J.', 'active' => false, 'country' => 'Belgium'],
    ])
        ->assertOk()
        ->assertJsonPath('data.display_name', 'Avery J.')
        ->assertJsonPath('data.data.active', false)
        ->assertJsonPath('data.data.country', 'Belgium');

    apiAs($admin)->getJson('/api/v1/dataobjects/'.$id)
        ->assertOk()
        ->assertJsonPath('data.data.country', 'Belgium');
});

it('validates data objects against their data type', function () {
    $dataType = makeApiPerson();
    $admin = userWithRole('Admin');

    apiAs($admin)->postJson('/api/v1/dataobjects', [
        'data_type_id' => $dataType->id,
        'display_name' => 'Avery',
        'data' => ['country' => 'Mars', 'unknown' => 'x'],
    ])->assertUnprocessable()->assertJsonValidationErrors(['data', 'data.country']);

    apiAs($admin)->postJson('/api/v1/dataobjects', ['display_name' => 'x'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('data_type_id');

    $dataObject = app(CreateDataObject::class)->handle($dataType, 'Avery', [], null);

    apiAs($admin)->putJson('/api/v1/dataobjects/'.$dataObject->id, [
        'data_type_id' => $dataType->id,
        'display_name' => 'Avery',
    ])->assertUnprocessable()->assertJsonValidationErrors('data_type_id');
});

it('applies the same object permissions as the web application', function () {
    $dataType = makeApiPerson();
    $dataObject = app(CreateDataObject::class)->handle($dataType, 'Avery', ['full_name' => 'Avery Jansen'], null);
    $readOnly = userWithRole('ReadOnly');

    apiAs($readOnly)->getJson('/api/v1/dataobjects/'.$dataObject->id)->assertOk();

    apiAs($readOnly)->postJson('/api/v1/dataobjects', [
        'data_type_id' => $dataType->id,
        'display_name' => 'New',
    ])->assertForbidden();

    apiAs($readOnly)->putJson('/api/v1/dataobjects/'.$dataObject->id, ['display_name' => 'Changed'])->assertForbidden();

    // Without any permission, even viewing an object is refused.
    apiAs(User::factory()->create())->getJson('/api/v1/dataobjects/'.$dataObject->id)->assertForbidden();
});

it('lists data objects without their values, paginated and filtered by type', function () {
    $person = makeApiPerson();
    $other = app(CreateDataType::class)->handle(apiPersonPayload(['name' => 'robot']), null);

    foreach (range(1, 3) as $number) {
        app(CreateDataObject::class)->handle($person, "Person $number", ['full_name' => 'Secret value'], null);
    }
    app(CreateDataObject::class)->handle($other, 'Robot 1', [], null);

    $user = userWithRole('ReadOnly');

    apiAs(User::factory()->create())->getJson('/api/v1/dataobjects')->assertForbidden();

    apiAs($user)->getJson('/api/v1/dataobjects?data_type='.$person->id.'&per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonMissingPath('data.0.data')
        ->assertDontSee('Secret value');

    apiAs($user)->getJson('/api/v1/dataobjects')->assertJsonPath('meta.total', 4);
    apiAs($user)->getJson('/api/v1/dataobjects?per_page=1000')->assertUnprocessable();
    apiAs($user)->getJson('/api/v1/dataobjects?data_type=9999')->assertUnprocessable();
});

// ---- Search

it('searches with masked values only', function () {
    $dataType = makeApiPerson();
    $create = app(CreateDataObject::class);
    $create->handle($dataType, 'Avery', ['full_name' => 'Avery Jansen', 'active' => true, 'country' => 'Netherlands'], null);
    $create->handle($dataType, 'Blair', ['full_name' => 'Blair Peeters', 'active' => false, 'country' => 'Belgium'], null);

    $response = apiAs(User::factory()->create())
        ->getJson('/api/v1/search?data_type='.$dataType->id.'&filters[country][]=Netherlands')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.display_name', 'A••••')
        ->assertJsonPath('data.0.values.0.name', 'full_name')
        ->assertJsonPath('data.0.values.0.value', 'Av••••••n')
        ->assertJsonPath('meta.total', 1);

    expect($response->getContent())->not->toContain('Jansen');
});

it('searches by value and several filter values', function () {
    $dataType = makeApiPerson();
    $create = app(CreateDataObject::class);
    $create->handle($dataType, 'Avery', ['full_name' => 'Avery Jansen', 'country' => 'Netherlands'], null);
    $create->handle($dataType, 'Blair', ['full_name' => 'Blair Peeters', 'country' => 'Belgium'], null);

    $user = User::factory()->create();

    apiAs($user)
        ->getJson('/api/v1/search?data_type='.$dataType->id.'&q=peeters')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.display_name', 'B••••');

    apiAs($user)
        ->getJson('/api/v1/search?data_type='.$dataType->id.'&filters[country][]=Netherlands&filters[country][]=Belgium')
        ->assertJsonCount(2, 'data');
});

it('requires a known data type, and lists everything without a value or filter', function () {
    $dataType = makeApiPerson();
    $user = User::factory()->create();

    apiAs($user)->getJson('/api/v1/search?data_type='.$dataType->id)
        ->assertOk()
        ->assertJsonStructure(['data']);

    apiAs($user)->getJson('/api/v1/search?q=x')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('data_type');

    apiAs($user)->getJson('/api/v1/search?data_type=9999&q=x')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('data_type');

    app('auth')->forgetGuards();

    test()->withoutToken()->getJson('/api/v1/search?data_type='.$dataType->id.'&q=x')->assertUnauthorized();
});

it('throttles api requests per address, also failed authentication attempts', function () {
    $statuses = [];

    foreach (range(1, 70) as $attempt) {
        $statuses[] = $this->getJson('/api/v1/datatypes')->status();
    }

    // The first 60 attempts are answered (401), the rest are refused (429).
    expect(array_count_values($statuses))->toBe([401 => 60, 429 => 10]);

    $this->getJson('/api/v1/datatypes')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');
});
