<?php

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Hash;

/**
 * Create a signed-in-capable user that holds no roles, with the roles and permissions seeded.
 */
function userWithoutRoles(): User
{
    (new RolesSeeder)->run();

    return User::factory()->create();
}

describe('user overview', function () {
    it('lists users with their roles', function () {
        $admin = adminUser();
        $user = User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.test']);
        $user->assignRole('ReadOnly');

        $response = $this->actingAs($admin)->get(route('users.index'));

        $response->assertOk()
            ->assertViewIs('admin.user.index')
            ->assertSee('Ada Lovelace')
            ->assertSee('ada@example.test')
            ->assertSee('ReadOnly');
    });

    it('redirects guests to the login page', function () {
        $this->get(route('users.index'))->assertRedirect(route('login'));
    });

    it('forbids users without user read permission from the overview and details', function () {
        $user = userWithoutRoles();
        $other = User::factory()->create();

        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('users.show', $other))->assertForbidden();
    });

    it('shows the details and roles of a user', function () {
        $admin = adminUser();
        $user = User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.test']);
        $user->assignRole('ReadOnly');

        $response = $this->actingAs($admin)->get(route('users.show', $user));

        $response->assertOk()
            ->assertViewIs('admin.user.show')
            ->assertSee('Ada Lovelace')
            ->assertSee('ada@example.test')
            ->assertSee('ReadOnly');
    });
});

describe('user creation', function () {
    it('renders the create form with the roles an Admin may assign', function () {
        $admin = adminUser();

        $response = $this->actingAs($admin)->get(route('users.create'));

        $response->assertOk()
            ->assertViewIs('admin.user.create')
            ->assertSee('name="roles[]"', false)
            ->assertSee('value="ReadOnly"', false)
            ->assertDontSee('value="Super-Admin"', false);
    });

    it('offers the Super-Admin role to a Super-Admin', function () {
        $superAdmin = userWithRole('Super-Admin');

        $this->actingAs($superAdmin)->get(route('users.create'))
            ->assertOk()
            ->assertSee('value="Super-Admin"', false);
    });

    it('creates a verified user with a hashed password and the selected roles', function () {
        $admin = adminUser();

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
            'roles' => ['User', 'ReadOnly'],
        ]);

        $user = User::where('email', 'grace@example.test')->firstOrFail();

        $response->assertRedirect(route('users.show', $user))
            ->assertSessionHas('status', 'User created successfully.');

        expect($user->name)->toBe('Grace Hopper')
            ->and(Hash::check('Str0ng!Passw0rd', $user->password))->toBeTrue()
            ->and($user->email_verified_at)->not->toBeNull()
            ->and($user->roles->pluck('name')->sort()->values()->all())->toBe(['ReadOnly', 'User']);
    });

    it('creates a user without roles when none are selected', function () {
        $admin = adminUser();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
        ])->assertRedirect();

        expect(User::where('email', 'grace@example.test')->firstOrFail()->roles)->toBeEmpty();
    });

    it('requires a name, an email address and a password', function () {
        $admin = adminUser();

        $response = $this->actingAs($admin)->post(route('users.store'), []);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
    });

    it('rejects an email address that is already in use', function () {
        $admin = adminUser();
        User::factory()->create(['email' => 'taken@example.test']);

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Grace Hopper',
            'email' => 'taken@example.test',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
        ]);

        $response->assertSessionHasErrors('email');
        expect(User::where('email', 'taken@example.test')->count())->toBe(1);
    });

    it('rejects a password that is not confirmed', function () {
        $admin = adminUser();

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'something else',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'grace@example.test']);
    });

    it('rejects roles that do not exist', function () {
        $admin = adminUser();

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
            'roles' => ['Unknown role'],
        ]);

        $response->assertSessionHasErrors('roles.0');
        $this->assertDatabaseMissing('users', ['email' => 'grace@example.test']);
    });

    it('rejects granting the Super-Admin role unless the creator is a Super-Admin', function () {
        $admin = adminUser();

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
            'roles' => ['Super-Admin'],
        ]);

        $response->assertSessionHasErrors('roles.0');
        $this->assertDatabaseMissing('users', ['email' => 'grace@example.test']);
    });

    it('lets a Super-Admin grant the Super-Admin role', function () {
        $superAdmin = userWithRole('Super-Admin');

        $this->actingAs($superAdmin)->post(route('users.store'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
            'roles' => ['Super-Admin'],
        ])->assertRedirect();

        expect(User::where('email', 'grace@example.test')->firstOrFail()->hasRole('Super-Admin'))->toBeTrue();
    });

    it('forbids users without user create permission from creating users', function () {
        $user = userWithoutRoles();

        $this->actingAs($user)->get(route('users.create'))->assertForbidden();

        $response = $this->actingAs($user)->post(route('users.store'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'grace@example.test']);
    });
});

describe('user editing', function () {
    it('renders the edit form with the assigned roles checked', function () {
        $admin = adminUser();
        $user = User::factory()->create();
        $user->assignRole('User');

        $response = $this->actingAs($admin)->get(route('users.edit', $user));

        $response->assertOk()
            ->assertViewIs('admin.user.edit')
            ->assertSee('name="roles[]"', false);

        expect($response->getContent())
            ->toMatch('/value="User"\s+checked/')
            ->not->toMatch('/value="Admin"\s+checked/');
    });

    it('updates the name, email address and roles of a user', function () {
        $admin = adminUser();
        $user = User::factory()->create();
        $user->assignRole('User');

        $response = $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'roles' => ['ReadOnly'],
        ]);

        $response->assertRedirect(route('users.show', $user))
            ->assertSessionHas('status', 'User updated successfully.');

        $user->refresh();

        expect($user->name)->toBe('Grace Hopper')
            ->and($user->email)->toBe('grace@example.test')
            ->and($user->roles->pluck('name')->all())->toBe(['ReadOnly']);
    });

    it('removes all roles when every role is unchecked', function () {
        $admin = adminUser();
        $user = User::factory()->create();
        $user->assignRole('User');

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
        ])->assertRedirect(route('users.show', $user));

        expect($user->refresh()->roles)->toBeEmpty();
    });

    it('keeps the current password when the password field is left blank', function () {
        $admin = adminUser();
        $user = User::factory()->create(['password' => 'Current!Passw0rd']);

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => 'Grace Hopper',
            'email' => $user->email,
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('users.show', $user));

        expect(Hash::check('Current!Passw0rd', $user->refresh()->password))->toBeTrue();
    });

    it('changes the password when a new one is provided', function () {
        $admin = adminUser();
        $user = User::factory()->create(['password' => 'Current!Passw0rd']);

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'Br4nd!NewPassw0rd',
            'password_confirmation' => 'Br4nd!NewPassw0rd',
        ])->assertRedirect(route('users.show', $user));

        expect(Hash::check('Br4nd!NewPassw0rd', $user->refresh()->password))->toBeTrue();
    });

    it('accepts the unchanged email address of the user being edited', function () {
        $admin = adminUser();
        $user = User::factory()->create(['email' => 'ada@example.test']);

        $response = $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.test',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect(route('users.show', $user));
    });

    it('rejects an email address used by another user', function () {
        $admin = adminUser();
        User::factory()->create(['email' => 'taken@example.test']);
        $user = User::factory()->create(['email' => 'ada@example.test']);

        $response = $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => 'Ada Lovelace',
            'email' => 'taken@example.test',
        ]);

        $response->assertSessionHasErrors('email');
        expect($user->refresh()->email)->toBe('ada@example.test');
    });

    it('rejects granting the Super-Admin role unless the editor is a Super-Admin', function () {
        $admin = adminUser();
        $user = User::factory()->create();
        $user->assignRole('User');

        $response = $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'roles' => ['Super-Admin'],
        ]);

        $response->assertSessionHasErrors('roles.0');
        expect($user->refresh()->hasRole('Super-Admin'))->toBeFalse();
    });

    it('lets a Super-Admin grant the Super-Admin role', function () {
        $superAdmin = userWithRole('Super-Admin');
        $user = User::factory()->create();

        $this->actingAs($superAdmin)->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'roles' => ['Super-Admin'],
        ])->assertRedirect(route('users.show', $user));

        expect($user->refresh()->hasRole('Super-Admin'))->toBeTrue();
    });

    it('does not change the roles of the signed-in user', function () {
        $admin = adminUser();

        $response = $this->actingAs($admin)->get(route('users.edit', $admin));

        expect($response->getContent())->toMatch('/value="Admin"\s+checked\s+disabled/');

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => 'New name',
            'email' => $admin->email,
            'roles' => ['ReadOnly'],
        ])->assertRedirect(route('users.show', $admin));

        $admin->refresh();

        expect($admin->name)->toBe('New name')
            ->and($admin->roles->pluck('name')->all())->toBe(['Admin']);
    });

    it('forbids users without user update permission from editing users', function () {
        $user = userWithoutRoles();
        $other = User::factory()->create();

        $this->actingAs($user)->get(route('users.edit', $other))->assertForbidden();

        $response = $this->actingAs($user)->put(route('users.update', $other), [
            'name' => 'Unauthorized change',
            'email' => $other->email,
        ]);

        $response->assertForbidden();
        expect($other->refresh()->name)->not->toBe('Unauthorized change');
    });

    it('forbids an Admin from editing a Super-Admin', function () {
        $admin = adminUser();
        $superAdmin = userWithRole('Super-Admin');

        $this->actingAs($admin)->get(route('users.edit', $superAdmin))->assertForbidden();

        $response = $this->actingAs($admin)->put(route('users.update', $superAdmin), [
            'name' => 'Hijacked',
            'email' => $superAdmin->email,
            'password' => 'Hijack3d!Passw0rd',
            'password_confirmation' => 'Hijack3d!Passw0rd',
        ]);

        $response->assertForbidden();
        expect($superAdmin->refresh()->name)->not->toBe('Hijacked');
    });
});

describe('user deletion', function () {
    it('renders the delete modal and removes the user together with their roles', function () {
        $admin = adminUser();
        $user = User::factory()->create(['name' => 'Ada Lovelace']);
        $user->assignRole('User');

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertSee('confirm-user-deletion-'.$user->id)
            ->assertSee('Delete Ada Lovelace?');

        $response = $this->actingAs($admin)->delete(route('users.destroy', $user));

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('status', 'User deleted successfully.');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('model_has_roles', [
            'model_id' => $user->id,
            'model_type' => User::class,
        ]);
    });

    it('forbids users without user delete permission from deleting users', function () {
        $user = userWithoutRoles();
        $user->givePermissionTo('user.read');
        $other = User::factory()->create();

        $this->actingAs($user)->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('confirm-user-deletion-'.$other->id);

        $this->actingAs($user)->delete(route('users.destroy', $other))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $other->id]);
    });

    it('prevents deleting your own account', function () {
        $admin = adminUser();

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('confirm-user-deletion-'.$admin->id);

        $this->actingAs($admin)->delete(route('users.destroy', $admin))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    });

    it('prevents an Admin from deleting a Super-Admin', function () {
        $admin = adminUser();
        $superAdmin = userWithRole('Super-Admin');

        $this->actingAs($admin)->delete(route('users.destroy', $superAdmin))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $superAdmin->id]);
    });

    it('lets a Super-Admin delete another Super-Admin', function () {
        $superAdmin = userWithRole('Super-Admin');
        $other = userWithRole('Super-Admin');

        $this->actingAs($superAdmin)->delete(route('users.destroy', $other))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $other->id]);
    });
});

describe('user source setting', function () {
    it('lets administrators look at and delete accounts that an identity provider manages', function () {
        config(['auth.user_source' => 'oidc']);
        $admin = adminUser();
        $user = User::factory()->create(['name' => 'Ada Lovelace', 'oidc_subject' => 'subject-1']);
        $user->assignRole('ReadOnly');

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertSee('Ada Lovelace')
            ->assertSee('Accounts are managed by your identity provider')
            ->assertSee('confirm-user-deletion-'.$user->id)
            ->assertDontSee(route('users.create'), false)
            ->assertDontSee(route('users.edit', $user), false);

        $this->actingAs($admin)->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('Ada Lovelace')
            ->assertSee('Identity provider')
            ->assertSee('ReadOnly')
            ->assertDontSee(route('users.edit', $user), false);

        $this->actingAs($admin)->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    });

    it('does not allow creating or editing accounts that an identity provider manages', function () {
        config(['auth.user_source' => 'oidc']);
        $admin = adminUser();
        $user = User::factory()->create(['name' => 'Ada Lovelace']);

        $this->actingAs($admin)->get(route('users.create'))->assertNotFound();
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
        ])->assertNotFound();
        $this->actingAs($admin)->get(route('users.edit', $user))->assertNotFound();
        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => 'Changed',
            'email' => $user->email,
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'grace@example.test']);
        expect($user->refresh()->name)->toBe('Ada Lovelace');
    });

    it('shows the users link in the menu when an identity provider manages the accounts', function () {
        config(['auth.user_source' => 'oidc']);
        $admin = adminUser();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('users.index'), false)
            ->assertSee(route('roles.index'), false);
    });

    it('keeps the protection of the delete action when an identity provider manages the accounts', function () {
        config(['auth.user_source' => 'oidc']);
        $admin = adminUser();
        $superAdmin = userWithRole('Super-Admin');
        $reader = userWithoutRoles();
        $reader->givePermissionTo('user.read');
        $other = User::factory()->create();

        $this->actingAs($admin)->delete(route('users.destroy', $superAdmin))->assertForbidden();
        $this->actingAs($admin)->delete(route('users.destroy', $admin))->assertForbidden();
        $this->actingAs($reader)->delete(route('users.destroy', $other))->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $other->id]);
    });
});

describe('looking at a user', function () {
    it('shows the effective permissions that the roles of a user give', function () {
        $admin = adminUser();
        $user = User::factory()->create();
        $user->assignRole('ReadOnly');

        $this->actingAs($admin)->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('Effective permissions')
            ->assertSee('dataobject.read')
            ->assertDontSee('dataobject.delete');
    });

    it('says when a user has no permissions', function () {
        $admin = adminUser();
        $user = User::factory()->create();

        $this->actingAs($admin)->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('This user has no permissions.');
    });
});

describe('last login', function () {
    it('shows when a user last signed in, or that they never did', function () {
        $admin = adminUser();
        $never = User::factory()->create(['name' => 'Never Signed In']);
        $recent = User::factory()->create(['name' => 'Recently Signed In', 'last_login_at' => '2026-12-01 09:30:00']);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertSee('Dec 1, 2026 09:30')
            ->assertSee('Never');

        $this->actingAs($admin)->get(route('users.show', $recent))->assertSee('Dec 1, 2026 09:30');
        $this->actingAs($admin)->get(route('users.show', $never))->assertSee('Never');
    });

    it('records the time of a password login', function () {
        $this->freezeTime();
        $user = User::factory()->create(['last_login_at' => null]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        expect($user->refresh()->last_login_at->toDateTimeString())->toBe(now()->toDateTimeString());
    });

    it('does not record a login when the password is wrong', function () {
        $user = User::factory()->create(['last_login_at' => null]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong']);

        expect($user->refresh()->last_login_at)->toBeNull();
    });

    it('leaves the updated time of the account alone', function () {
        $user = User::factory()->create(['updated_at' => '2026-01-01 00:00:00']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);

        expect($user->refresh()->updated_at->toDateTimeString())->toBe('2026-01-01 00:00:00');
    });
});

describe('sorting and source of the user overview', function () {
    it('shows whether an account signs in locally or through the identity provider', function () {
        $admin = adminUser();
        User::factory()->create(['name' => 'Sso Person', 'oidc_subject' => 'sub-123']);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertSee('Identity provider')
            ->assertSee('Local password');
    });

    it('sorts by name by default', function () {
        $admin = adminUser();
        User::factory()->create(['name' => 'Zed Last']);
        User::factory()->create(['name' => 'Aaron First']);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertSeeInOrder(['Aaron First', 'Zed Last']);

        $this->actingAs($admin)->get(route('users.index', ['sort' => 'name', 'direction' => 'desc']))
            ->assertSeeInOrder(['Zed Last', 'Aaron First']);
    });

    it('sorts by last login and keeps people who never signed in at the end', function () {
        $admin = adminUser();
        User::factory()->create(['name' => 'Recent Rita', 'last_login_at' => now()->subHour()]);
        User::factory()->create(['name' => 'Old Oscar', 'last_login_at' => now()->subYear()]);
        User::factory()->create(['name' => 'Never Nina', 'last_login_at' => null]);

        $this->actingAs($admin)->get(route('users.index', ['sort' => 'last_login', 'direction' => 'desc']))
            ->assertSeeInOrder(['Recent Rita', 'Old Oscar', 'Never Nina']);

        $this->actingAs($admin)->get(route('users.index', ['sort' => 'last_login', 'direction' => 'asc']))
            ->assertSeeInOrder(['Old Oscar', 'Recent Rita', 'Never Nina']);
    });

    it('sorts by created date', function () {
        $admin = adminUser();
        User::factory()->create(['name' => 'Newer Nick', 'created_at' => now()->subDay()]);
        User::factory()->create(['name' => 'Older Olga', 'created_at' => now()->subYear()]);

        $this->actingAs($admin)->get(route('users.index', ['sort' => 'created', 'direction' => 'asc']))
            ->assertSeeInOrder(['Older Olga', 'Newer Nick']);
    });

    it('rejects an unknown sort column', function () {
        $this->actingAs(adminUser())->get(route('users.index', ['sort' => 'password']))
            ->assertSessionHasErrors('sort');
    });

    it('keeps the sorting when moving to another page', function () {
        $admin = adminUser();
        User::factory()->count(12)->create();

        $this->actingAs($admin)->get(route('users.index', ['sort' => 'created', 'direction' => 'desc']))
            ->assertSee('sort=created', false)
            ->assertSee('direction=desc', false);
    });
});
