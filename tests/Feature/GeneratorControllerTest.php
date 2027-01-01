<?php

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

describe('generator catalog', function () {
    it('redirects guests to sign in before showing the generator catalog', function () {
        $this->get(route('generators.index'))
            ->assertRedirect(route('login'));
    });

    it('shows automatically discovered generators in the navigation', function () {
        $user = userWithRole('User');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Generators')
            ->assertSee('IBAN number')
            ->assertSee('Person (name and email)');
    });

    it('requires the read permission to view the generator catalog', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('generators.index'))
            ->assertForbidden();
    });

    it('hides generators completely without the read permission, also with the other permissions', function () {
        $user = tester();
        foreach (['generators.create', 'generators.delete'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee(route('generators.show', 'iban'), false);
        $this->actingAs($user)->get(route('generators.show', 'iban'))->assertForbidden();
        $this->actingAs($user)->post(route('generators.generate', 'iban'), ['settings' => ['country' => 'BE']])->assertForbidden();
        $this->actingAs($user)->delete(route('generators.history.destroy', 1))->assertForbidden();

        expect($user->generatorHistories()->count())->toBe(0);
    });

    it('no longer has an update permission', function () {
        userWithRole('Admin');

        expect(Permission::query()->where('name', 'generators.update')->exists())->toBeFalse();
    });

    it('shows the IBAN country setting to users who can generate', function () {
        $user = userWithRole('User');

        $this->actingAs($user)
            ->get(route('generators.show', ['generator' => 'iban']))
            ->assertOk()
            ->assertSee('name="settings[country]"', false)
            ->assertSee('value="NL"', false)
            ->assertSee('Netherlands (NL)');
    });

    it('registers generator permissions for the default roles', function () {
        userWithRole('User');

        $admin = Role::findByName('Admin');
        $user = Role::findByName('User');
        $readonly = Role::findByName('ReadOnly');

        foreach (['generators.read', 'generators.create', 'generators.delete'] as $permission) {
            expect($admin->hasPermissionTo($permission))->toBeTrue();
        }

        expect($user->hasPermissionTo('generators.read'))->toBeTrue()
            ->and($user->hasPermissionTo('generators.create'))->toBeTrue()
            ->and($user->hasPermissionTo('generators.delete'))->toBeFalse()
            ->and($readonly->hasPermissionTo('generators.read'))->toBeTrue()
            ->and($readonly->hasPermissionTo('generators.create'))->toBeFalse();
    });
});

describe('data generation', function () {
    it('generates and stores an IBAN in the signed-in user history', function () {
        $user = userWithRole('User');

        $response = $this->actingAs($user)
            ->post(route('generators.generate', ['generator' => 'iban']), [
                'settings' => ['country' => 'BE'],
            ]);

        $response->assertRedirect(route('generators.show', ['generator' => 'iban']))
            ->assertSessionHas('status', 'Value generated successfully.');

        $history = $user->generatorHistories()->firstOrFail();
        $iban = $history->data['IBAN'];

        expect($history->generator)->toBe('iban')
            ->and($history->generator_name)->toBe('IBAN number')
            ->and($history->settings)->toBe(['Country' => 'Belgium (BE)'])
            ->and(substr($iban, 0, 2))->toBe('BE')
            ->and(preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]+$/', $iban))->toBe(1);
    });

    it('rejects IBAN countries that are not offered by the generator', function () {
        $user = userWithRole('User');

        $this->actingAs($user)
            ->post(route('generators.generate', ['generator' => 'iban']), [
                'settings' => ['country' => 'XX'],
            ])
            ->assertSessionHasErrors('settings.country');

        expect($user->generatorHistories()->count())->toBe(0);
    });

    it('requires an IBAN country setting', function () {
        $user = userWithRole('User');

        $this->actingAs($user)
            ->post(route('generators.generate', ['generator' => 'iban']))
            ->assertSessionHasErrors('settings.country');

        expect($user->generatorHistories()->count())->toBe(0);
    });

    it('generates a person name and email together', function () {
        $user = userWithRole('User');

        $this->actingAs($user)
            ->post(route('generators.generate', ['generator' => 'person']), ['settings' => ['theme' => 'dutch']])
            ->assertRedirect(route('generators.show', ['generator' => 'person']));

        $history = $user->generatorHistories()->firstOrFail();

        expect(array_keys($history->data))->toBe(['Name', 'Email'])
            ->and($history->data['Name'])->not->toBeEmpty()
            ->and($history->data['Email'])->toBeEmail();
    });

    it('forbids users without create permission from generating values', function () {
        $user = userWithRole('ReadOnly');

        $this->actingAs($user)
            ->get(route('generators.show', ['generator' => 'iban']))
            ->assertOk()
            ->assertSee('IBAN number')
            ->assertDontSee('name="settings[country]"', false)
            ->assertDontSee('action="'.route('generators.generate', ['generator' => 'iban']).'"', false);

        $this->actingAs($user)
            ->post(route('generators.generate', ['generator' => 'iban']))
            ->assertForbidden();

        expect($user->generatorHistories()->count())->toBe(0);
    });

    it('returns not found when a generator key is not registered', function () {
        $user = userWithRole('User');

        $this->actingAs($user)
            ->post(route('generators.generate', ['generator' => 'unknown']))
            ->assertNotFound();

        expect($user->generatorHistories()->count())->toBe(0);
    });
});

describe('generator history', function () {
    it('shows only the signed-in user history and hides records owned by others', function () {
        $user = userWithRole('Admin');
        $otherUser = User::factory()->create();

        $user->generatorHistories()->create([
            'generator' => 'iban',
            'generator_name' => 'IBAN number',
            'data' => ['IBAN' => 'OWN-IBAN-VALUE'],
        ]);
        $otherUser->generatorHistories()->create([
            'generator' => 'iban',
            'generator_name' => 'IBAN number',
            'data' => ['IBAN' => 'PRIVATE-IBAN-VALUE'],
        ]);

        $this->actingAs($user)
            ->get(route('generators.show', ['generator' => 'iban']))
            ->assertOk()
            ->assertSee('OWN-IBAN-VALUE')
            ->assertDontSee('PRIVATE-IBAN-VALUE');
    });

    it('shows only the selected generator history on its page', function () {
        $user = userWithRole('Admin');
        $user->generatorHistories()->create([
            'generator' => 'iban',
            'generator_name' => 'IBAN number',
            'settings' => ['Country' => 'Belgium (BE)'],
            'data' => ['IBAN' => 'BELGIUM-IBAN-VALUE'],
        ]);
        $user->generatorHistories()->create([
            'generator' => 'person',
            'generator_name' => 'Person (name and email)',
            'settings' => [],
            'data' => ['Name' => 'Someone Else', 'Email' => 'person@example.test'],
        ]);

        $this->actingAs($user)
            ->get(route('generators.show', ['generator' => 'iban']))
            ->assertOk()
            ->assertSee('BELGIUM-IBAN-VALUE')
            ->assertSee('Belgium (BE)')
            ->assertDontSee('Someone Else')
            ->assertDontSee('person@example.test');
    });

    it('allows users with delete permission to remove their history entry', function () {
        $user = userWithRole('Admin');
        $history = $user->generatorHistories()->create([
            'generator' => 'iban',
            'generator_name' => 'IBAN number',
            'data' => ['IBAN' => 'OWN-IBAN-VALUE'],
        ]);

        $this->actingAs($user)
            ->delete(route('generators.history.destroy', ['history' => $history->id]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Generated value deleted successfully.');

        $this->assertDatabaseMissing('generator_histories', ['id' => $history->id]);
    });

    it('forbids deletion without delete permission', function () {
        $user = userWithRole('ReadOnly');
        $history = $user->generatorHistories()->create([
            'generator' => 'iban',
            'generator_name' => 'IBAN number',
            'data' => ['IBAN' => 'OWN-IBAN-VALUE'],
        ]);

        $this->actingAs($user)
            ->delete(route('generators.history.destroy', ['history' => $history->id]))
            ->assertForbidden();

        $this->assertDatabaseHas('generator_histories', ['id' => $history->id]);
    });

    it('returns not found when a user attempts to delete another user history entry', function () {
        $user = userWithRole('Admin');
        $otherUser = User::factory()->create();
        $history = $otherUser->generatorHistories()->create([
            'generator' => 'iban',
            'generator_name' => 'IBAN number',
            'data' => ['IBAN' => 'PRIVATE-IBAN-VALUE'],
        ]);

        $this->actingAs($user)
            ->delete(route('generators.history.destroy', ['history' => $history->id]))
            ->assertNotFound();

        $this->assertDatabaseHas('generator_histories', ['id' => $history->id]);
    });
});
