<?php

use App\Actions\Tokens\CreatePersonalAccessToken;
use App\Enums\TokenScope;
use App\Models\DataObject;
use App\Models\DataObjectClaim;
use App\Models\DataType;

function maskedAccount(): DataObject
{
    $type = DataType::query()->create(['name' => 'account', 'display_name' => 'Account']);
    $type->properties()->create(['name' => 'iban', 'display_name' => 'IBAN', 'storage_type' => 'string', 'control_type' => 'textbox', 'masked' => true]);

    return $type->objects()->create(['display_name' => 'Secret account', 'data' => ['iban' => 'NL91ABNA0417164300']]);
}

it('masks the details and list pages for a role without the permission', function (string $role) {
    $object = maskedAccount();
    $user = userWithRole($role);

    foreach ([route('dataobjects.show', $object), route('dataobjects.list', $object->data_type_id)] as $url) {
        $this->actingAs($user)->get($url)->assertOk()
            ->assertDontSee('NL91ABNA0417164300')
            ->assertDontSee('Secret account');
    }
})->with(['User', 'ReadOnly']);

it('masks the API for a role without the permission', function () {
    $object = maskedAccount();
    $user = userWithRole('ReadOnly');

    $this->actingAs($user, 'api')->getJson(route('api.v1.dataobjects.show', $object))
        ->assertOk()
        ->assertJsonPath('data.masked', true)
        ->assertDontSee('NL91ABNA0417164300')
        ->assertDontSee('Secret account');
    $this->actingAs($user, 'api')->getJson(route('api.v1.dataobjects.index'))
        ->assertOk()
        ->assertDontSee('Secret account');
});

it('shows the values to whoever holds the claim', function () {
    $object = maskedAccount();
    $user = userWithRole('User');
    DataObjectClaim::query()->create(['data_object_id' => $object->id, 'user_id' => $user->id]);

    $this->actingAs($user)->get(route('dataobjects.show', $object))->assertSee('NL91ABNA0417164300');
    $this->actingAs($user, 'api')->getJson(route('api.v1.dataobjects.show', $object))
        ->assertJsonPath('data.data.iban', 'NL91ABNA0417164300');
});

it('does not let somebody edit values they may not see', function () {
    $object = maskedAccount();
    $user = userWithRole('User');
    $user->givePermissionTo('dataobject.update');

    $this->actingAs($user)->get(route('dataobjects.edit', $object))->assertForbidden();
    $token = app(CreatePersonalAccessToken::class)->handle($user, 'Test', TokenScope::Write, now()->addDay())->plainText;
    app('auth')->forgetGuards();
    $this->withToken($token)->putJson(route('api.v1.dataobjects.update', $object), ['display_name' => 'x', 'data' => ['iban' => 'y']])
        ->assertForbidden();
    expect($object->refresh()->data['iban'])->toBe('NL91ABNA0417164300');
});

it('shows the values to administrators', function () {
    $object = maskedAccount();

    $this->actingAs(adminUser())->get(route('dataobjects.show', $object))->assertSee('NL91ABNA0417164300');
});
