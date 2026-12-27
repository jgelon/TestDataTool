<?php

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Spatie\Permission\Models\Role;

/** A helpdesk account: may manage users, and holds what the ReadOnly role holds. */
function helpdesk(): User
{
    (new RolesSeeder)->run();

    $role = Role::findOrCreate('Helpdesk', 'web');
    $role->syncPermissions([
        ...Role::findByName('ReadOnly')->permissions->pluck('name'),
        'user.read', 'user.create', 'user.update', 'user.delete',
    ]);

    return userWithRole('Helpdesk');
}

function newUserPayload(array $roles): array
{
    return [
        'name' => 'Grace Hopper',
        'email' => 'grace@example.test',
        'password' => 'Str0ng!Passw0rd',
        'password_confirmation' => 'Str0ng!Passw0rd',
        'roles' => $roles,
    ];
}

it('offers only the roles that stay within your own permissions', function () {
    $this->actingAs(helpdesk())->get(route('users.create'))
        ->assertOk()
        ->assertSee('value="ReadOnly"', false)
        ->assertSee('value="Helpdesk"', false)
        ->assertDontSee('value="User"', false)
        ->assertDontSee('value="Admin"', false)
        ->assertDontSee('value="Super-Admin"', false);
});

it('refuses to grant a role that allows more than you may do', function () {
    $actor = helpdesk();

    $this->actingAs($actor)->post(route('users.store'), newUserPayload(['Admin']))
        ->assertSessionHasErrors('roles.0');
    expect(User::where('email', 'grace@example.test')->exists())->toBeFalse();

    $target = userWithRole('ReadOnly');
    $this->actingAs($actor)->put(route('users.update', $target), [
        'name' => $target->name,
        'email' => $target->email,
        'roles' => ['Admin'],
    ])->assertSessionHasErrors('roles.0');
    expect($target->fresh()->hasRole('Admin'))->toBeFalse();
});

it('keeps you from managing an account that may do more than you', function () {
    $actor = helpdesk();
    $admin = userWithRole('Admin');

    $this->actingAs($actor)->get(route('users.edit', $admin))->assertForbidden();
    $this->actingAs($actor)->put(route('users.update', $admin), newUserPayload([]))->assertForbidden();
    $this->actingAs($actor)->delete(route('users.destroy', $admin))->assertForbidden();

    expect($actor->can('update', userWithRole('ReadOnly')))->toBeTrue()
        ->and($actor->can('update', $actor))->toBeTrue()
        ->and($admin->can('update', $actor))->toBeTrue();
});

it('counts permissions granted directly to an account', function () {
    $actor = helpdesk();
    $target = userWithRole('ReadOnly');
    $target->givePermissionTo('audit.read');

    expect($actor->can('update', $target))->toBeFalse();
});
