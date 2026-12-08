<?php

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Spatie\Permission\Models\Role;

describe('role editing', function () {
    it('renders available permissions with the role assignments checked', function () {
        $user = adminUser();
        $role = Role::findByName('User');

        $response = $this->actingAs($user)->get(route('roles.edit', $role));

        $response->assertOk()
            ->assertViewIs('admin.role.edit')
            ->assertSee('name="permissions[]"', false)
            ->assertSee('value="datatype.view" checked', false)
            ->assertSee('value="role.delete"', false);
    });

    it('updates the role name and synchronizes its selected permissions', function () {
        $user = adminUser();
        $role = Role::findByName('User');

        $response = $this->actingAs($user)->put(route('roles.update', $role), [
            'name' => 'Content editor',
            'permissions' => ['datatype.update', 'dataobject.view'],
        ]);

        $response->assertRedirect(route('roles.show', $role))
            ->assertSessionHas('status', 'Role updated successfully.');

        expect($role->refresh()->permissions->pluck('name')->sort()->values()->all())
            ->toBe(['dataobject.view', 'datatype.update']);
        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Content editor',
        ]);
    });

    it('removes all permissions when every permission is unchecked', function () {
        $user = adminUser();
        $role = Role::findByName('User');

        $response = $this->actingAs($user)->put(route('roles.update', $role), [
            'name' => $role->name,
        ]);

        $response->assertRedirect(route('roles.show', $role));

        expect($role->refresh()->permissions)->toBeEmpty();
    });

    it('rejects permissions that are not registered for the role guard', function () {
        $user = adminUser();
        $role = Role::findByName('User');

        $response = $this->actingAs($user)->put(route('roles.update', $role), [
            'name' => 'Content editor',
            'permissions' => ['unknown.permission'],
        ]);

        $response->assertSessionHasErrors('permissions.0');

        $role->refresh();

        expect($role->name)->toBe('User');
        expect($role->permissions->pluck('name')->sort()->values()->all())
            ->toBe(['dataobject.view', 'datatype.view']);
    });

    it('rejects a name already used by another role', function () {
        $user = adminUser();
        $role = Role::findByName('User');

        $response = $this->actingAs($user)->put(route('roles.update', $role), [
            'name' => 'Admin',
            'permissions' => ['datatype.view'],
        ]);

        $response->assertSessionHasErrors('name');

        expect($role->refresh()->name)->toBe('User');
    });

    it('forbids users without role update permission from editing roles', function () {
        (new RolesSeeder)->run();
        $user = User::factory()->create();
        $role = Role::findByName('User');

        $response = $this->actingAs($user)->get(route('roles.edit', $role));

        $response->assertForbidden();
    });

    it('forbids users without role update permission from changing roles', function () {
        (new RolesSeeder)->run();
        $user = User::factory()->create();
        $role = Role::findByName('User');

        $response = $this->actingAs($user)->put(route('roles.update', $role), [
            'name' => 'Unauthorized change',
            'permissions' => [],
        ]);

        $response->assertForbidden();

        expect($role->refresh()->name)->toBe('User');
    });
});
