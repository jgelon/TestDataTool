<?php

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

describe('role editing', function () {
    it('renders available permissions with the role assignments checked', function () {
        $user = adminUser();
        $role = Role::findByName('User');
        $datatypeView = Permission::findByName('datatype.read');

        $response = $this->actingAs($user)->get(route('roles.edit', $role));

        $response->assertOk()
            ->assertViewIs('admin.role.edit')
            ->assertSee('name="permissions[]"', false)
            ->assertSeeInOrder([
                'id="permission-'.$datatypeView->id.'"',
                'value="datatype.read"',
            ], false)
            ->assertSee('value="role.delete"', false);
    });

    it('updates the role name and synchronizes its selected permissions', function () {
        $user = adminUser();
        $role = Role::findByName('User');

        $response = $this->actingAs($user)->put(route('roles.update', $role), [
            'name' => 'Content editor',
            'permissions' => ['datatype.update', 'dataobject.read'],
        ]);

        $response->assertRedirect(route('roles.show', $role))
            ->assertSessionHas('status', 'Role updated successfully.');

        expect($role->refresh()->permissions->pluck('name')->sort()->values()->all())
            ->toBe(['dataobject.read', 'datatype.read', 'datatype.update']);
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
            ->toBe(['dataobject.claim', 'dataobject.read', 'dataobject.search', 'datatype.read', 'generators.create', 'generators.read']);
    });

    it('rejects a name already used by another role', function () {
        $user = adminUser();
        $role = Role::findByName('User');

        $response = $this->actingAs($user)->put(route('roles.update', $role), [
            'name' => 'Admin',
            'permissions' => ['datatype.read'],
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

    it('forbids editing the Super-Admin role', function () {
        $user = adminUser();
        $role = Role::findByName('Super-Admin');

        $response = $this->actingAs($user)->get(route('roles.edit', $role));

        $response->assertForbidden();
    });
});

describe('role creation', function () {
    it('renders the create form with all available permissions', function () {
        $user = adminUser();

        $response = $this->actingAs($user)->get(route('roles.create'));

        $response->assertOk()
            ->assertViewIs('admin.role.create')
            ->assertSee('name="permissions[]"', false)
            ->assertSee('value="role.delete"', false);
    });

    it('creates a role and assigns its selected permissions', function () {
        $user = adminUser();

        $response = $this->actingAs($user)->post(route('roles.store'), [
            'name' => 'Auditor',
            'permissions' => ['datatype.read', 'role.read'],
        ]);

        $role = Role::findByName('Auditor');

        $response->assertRedirect(route('roles.show', $role))
            ->assertSessionHas('status', 'Role created successfully.');

        expect($role->permissions->pluck('name')->sort()->values()->all())
            ->toBe(['datatype.read', 'role.read']);
    });

    it('creates a role without permissions when none are selected', function () {
        $user = adminUser();

        $response = $this->actingAs($user)->post(route('roles.store'), [
            'name' => 'Observer',
        ]);

        $role = Role::findByName('Observer');

        $response->assertRedirect(route('roles.show', $role));

        expect($role->permissions)->toBeEmpty();
    });

    it('rejects unregistered permissions when creating a role', function () {
        $user = adminUser();

        $response = $this->actingAs($user)->post(route('roles.store'), [
            'name' => 'Auditor',
            'permissions' => ['unknown.permission'],
        ]);

        $response->assertSessionHasErrors('permissions.0');
        $this->assertDatabaseMissing('roles', ['name' => 'Auditor']);
    });

    it('forbids users without role create permission from creating roles', function () {
        (new RolesSeeder)->run();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('roles.store'), [
            'name' => 'Unauthorized role',
            'permissions' => [],
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('roles', ['name' => 'Unauthorized role']);
    });
});

describe('role deletion', function () {
    it('renders the delete modal and removes a role from its assigned users', function () {
        $admin = adminUser();
        $role = Role::findByName('User');
        $superAdmin = Role::findByName('Super-Admin');
        $assignedUser = User::factory()->create();
        $assignedUser->assignRole($role);

        $this->actingAs($admin)->get(route('roles.index'))
            ->assertOk()
            ->assertSee('confirm-role-deletion-'.$role->id)
            ->assertSee('Delete User?', false)
            ->assertDontSee('confirm-role-deletion-'.$superAdmin->id);

        $response = $this->delete(route('roles.destroy', $role));

        $response->assertRedirect(route('roles.index'))
            ->assertSessionHas('status', 'Role deleted successfully.');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseMissing('model_has_roles', ['role_id' => $role->id]);
        $this->assertDatabaseMissing('role_has_permissions', ['role_id' => $role->id]);
    });

    it('forbids users without role delete permission from deleting roles', function () {
        (new RolesSeeder)->run();
        $user = User::factory()->create();
        $user->givePermissionTo('role.read');
        $role = Role::findByName('User');

        $this->actingAs($user)->get(route('roles.index'))
            ->assertOk()
            ->assertDontSee('Delete role');

        $response = $this->delete(route('roles.destroy', $role));

        $response->assertForbidden();
        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    });

    it('prevents deleting the Super-Admin role', function () {
        $admin = adminUser();
        $role = Role::findByName('Super-Admin');

        $response = $this->actingAs($admin)->delete(route('roles.destroy', $role));

        $response->assertForbidden();
        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    });
});
