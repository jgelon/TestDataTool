<?php

use App\Actions\Tokens\CreatePersonalAccessToken;
use App\Enums\TokenScope;
use App\Models\DataObjectClaim;
use App\Models\DataType;
use App\Models\User;
use Tests\TestCase;

beforeEach(function () {
    $this->type = DataType::query()->create(['name' => 'customer', 'display_name' => 'Customer']);
    $this->type->properties()->create(['name' => 'country', 'display_name' => 'Country', 'storage_type' => 'string', 'control_type' => 'dropdown', 'options' => ['NL', 'BE'], 'searchable' => true]);
    $this->belgian = $this->type->objects()->create(['display_name' => 'B', 'data' => ['country' => 'BE']]);
    $this->first = $this->type->objects()->create(['display_name' => 'N1', 'data' => ['country' => 'NL']]);
    $this->second = $this->type->objects()->create(['display_name' => 'N2', 'data' => ['country' => 'NL']]);
});

function claimingAs(User $user): TestCase
{
    app('auth')->forgetGuards();

    return test()->withToken(app(CreatePersonalAccessToken::class)->handle($user, 'Test', TokenScope::Write, now()->addDay())->plainText);
}

it('claims the next free object that matches, until there is none', function () {
    $user = tester();
    $body = ['data_type' => $this->type->id, 'filters' => ['country' => ['NL']], 'test_ids' => 'T-1'];

    claimingAs($user)->postJson('/api/v1/claims/next', $body)->assertCreated()->assertJsonPath('data.id', $this->first->id)->assertJsonPath('data.data.country', 'NL');
    claimingAs($user)->postJson('/api/v1/claims/next', $body)->assertCreated()->assertJsonPath('data.id', $this->second->id);
    claimingAs($user)->postJson('/api/v1/claims/next', $body)->assertNotFound();

    expect(DataObjectClaim::query()->where('test_ids', 'T-1')->count())->toBe(2);
});

it('refuses a filter it does not know instead of claiming something else', function () {
    claimingAs(tester())->postJson('/api/v1/claims/next', ['data_type' => $this->type->id, 'filters' => ['contry' => ['NL']]])
        ->assertUnprocessable();

    expect(DataObjectClaim::query()->count())->toBe(0);
});

it('claims and releases one object, for its owner only', function () {
    $owner = tester();
    $url = "/api/v1/dataobjects/{$this->first->id}/claim";

    claimingAs($owner)->postJson($url)->assertCreated();
    claimingAs(tester())->postJson($url)->assertConflict();
    claimingAs(tester())->deleteJson($url)->assertForbidden();
    claimingAs($owner)->deleteJson($url)->assertNoContent();
    claimingAs($owner)->deleteJson($url)->assertNotFound();
});

it('needs the claim permission', function () {
    claimingAs(User::factory()->create())->postJson("/api/v1/dataobjects/{$this->first->id}/claim")->assertForbidden();
});
