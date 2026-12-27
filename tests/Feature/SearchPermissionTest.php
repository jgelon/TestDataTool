<?php

use App\Models\DataObject;
use App\Models\DataObjectClaim;
use App\Models\DataType;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Spatie\Permission\Models\Role;

function protectedObject(): DataObject
{
    $type = DataType::query()->create(['name' => 'account', 'display_name' => 'Account']);
    $type->properties()->create(['name' => 'iban', 'display_name' => 'IBAN', 'storage_type' => 'string', 'control_type' => 'textbox', 'searchable' => true, 'masked' => true]);

    return $type->objects()->create(['display_name' => 'Account A', 'data' => ['iban' => 'NL91ABNA0417164300']]);
}

it('does not let somebody without a role search or claim', function () {
    $object = protectedObject();
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('search.index'))->assertForbidden();
    $this->actingAs($user)->get(route('search.results', ['data_type' => $object->data_type_id]))->assertForbidden();
    $this->actingAs($user)->get(route('search.suggestions', ['data_type' => $object->data_type_id, 'property' => 'iban']))->assertForbidden();
    $this->actingAs($user)->get(route('search.show', $object))->assertForbidden();
    $this->actingAs($user)->post(route('claims.store', $object))->assertForbidden();

    expect(DataObjectClaim::query()->count())->toBe(0);
});

it('lets whoever holds a claim still see the object', function () {
    $object = protectedObject();
    $user = User::factory()->create();
    DataObjectClaim::query()->create(['data_object_id' => $object->id, 'user_id' => $user->id]);

    $this->actingAs($user)->get(route('search.show', $object))->assertOk()->assertSee('NL91ABNA0417164300');
});

it('gives the standard roles the search and claim permissions', function (string $role) {
    $user = userWithRole($role);

    expect($user->can('dataobject.search'))->toBeTrue()
        ->and($user->can('dataobject.claim'))->toBeTrue();
})->with(['Admin', 'User']);

it('lets the ReadOnly role search but not claim', function () {
    $object = protectedObject();
    $user = userWithRole('ReadOnly');

    $this->actingAs($user)->get(route('search.show', $object))->assertOk();
    $this->actingAs($user)->post(route('claims.store', $object))->assertForbidden();

    expect($user->can('dataobject.search'))->toBeTrue()
        ->and(DataObjectClaim::query()->count())->toBe(0);
});

it('takes claiming away from the ReadOnly role of an existing installation', function () {
    (new RolesSeeder)->run();
    Role::findByName('ReadOnly')->givePermissionTo('dataobject.claim', 'dataobject.bulk_claim');

    (require database_path('migrations/2026_12_27_110000_remove_claiming_from_readonly_role.php'))->up();

    expect(Role::findByName('ReadOnly')->permissions->pluck('name')->all())
        ->toContain('dataobject.search')
        ->not->toContain('dataobject.claim', 'dataobject.bulk_claim')
        ->and(Role::findByName('User')->hasPermissionTo('dataobject.claim'))->toBeTrue();
});

it('switches self-registration off when configured', function () {
    config(['auth.registration' => false]);

    $this->get(route('register'))->assertNotFound();
    $this->post(route('register'), ['name' => 'Eve', 'email' => 'eve@example.com', 'password' => 'Sup3r-secret!', 'password_confirmation' => 'Sup3r-secret!'])->assertNotFound();
    $this->get(route('home'))->assertOk()->assertDontSee(route('register'), false);

    expect(User::query()->count())->toBe(0);
});
