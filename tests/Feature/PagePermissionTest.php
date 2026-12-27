<?php

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    (new RolesSeeder)->run();
});

it('keeps the roles and data types pages from users without the permission', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('roles.index'))->assertForbidden();
    $this->get(route('roles.show', Role::findByName('Admin')))->assertForbidden();
    $this->get(route('datatypes.index'))->assertForbidden();
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(route('roles.index'), false)
        ->assertDontSee(route('datatypes.index'), false);
});

it('shows each page to a user with its read permission', function (string $permission, string $route) {
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    $this->actingAs($user)->get(route($route))->assertOk();
})->with([
    ['role.read', 'roles.index'],
    ['datatype.read', 'datatypes.index'],
]);

it('keeps data types from api tokens of users without the permission', function () {
    $type = makeApiPerson();

    apiAs(User::factory()->create())->getJson('/api/v1/datatypes')->assertForbidden();
    apiAs(User::factory()->create())->getJson('/api/v1/datatypes/'.$type->getRouteKey())->assertForbidden();
});

it('has no web page for a single data type', function () {
    expect(Route::has('datatypes.show'))->toBeFalse();
});
