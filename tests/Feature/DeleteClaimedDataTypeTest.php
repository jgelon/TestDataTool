<?php

use App\Actions\Tokens\CreatePersonalAccessToken;
use App\Enums\TokenScope;
use App\Models\DataObjectClaim;
use App\Models\DataType;

it('keeps a data type while one of its objects is claimed', function () {
    $admin = adminUser();
    $type = DataType::query()->create(['name' => 'customer', 'display_name' => 'Customer']);
    $object = $type->objects()->create(['display_name' => 'A', 'data' => []]);
    $claim = DataObjectClaim::query()->create(['data_object_id' => $object->id, 'user_id' => $admin->id]);

    $token = app(CreatePersonalAccessToken::class)->handle($admin, 'Test', TokenScope::Write, now()->addDay())->plainText;

    $this->actingAs($admin)->delete(route('datatypes.destroy', $type))->assertSessionHas('error');
    app('auth')->forgetGuards();
    $this->withToken($token)->deleteJson(route('api.v1.datatypes.destroy', $type))->assertConflict();
    expect($type->fresh())->not->toBeNull()
        ->and($object->fresh())->not->toBeNull();

    $claim->delete();

    $this->withToken($token)->deleteJson(route('api.v1.datatypes.destroy', $type))->assertNoContent();
    expect($type->fresh())->toBeNull();
});
