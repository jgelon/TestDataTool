<?php

use App\Support\RolePermissions;
use Database\Seeders\RolesSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('describes every permission, and only refers to permissions that exist', function () {
    (new RolesSeeder)->run();
    $definitions = app(RolePermissions::class)->definitions();
    $referenced = collect(config('role_permissions.presets'))->pluck('permissions')->reject(fn ($names) => $names === '*')->flatten()
        ->merge(config('role_permissions.highlights'))
        ->merge(collect($definitions)->pluck('requires')->flatten())
        ->filter();

    expect(array_keys($definitions))->toEqualCanonicalizing(Permission::query()->pluck('name')->all())
        ->and($referenced->diff(array_keys($definitions))->all())->toBe([]);
});

it('has a Dutch text for every label and description', function () {
    $dutch = json_decode(file_get_contents(lang_path('nl.json')), true);
    $texts = collect(config('role_permissions.groups'))->pluck('label')
        ->merge(collect(app(RolePermissions::class)->definitions())->flatMap(fn (array $definition) => [$definition['label'], $definition['description'], $definition['hint'] ?? null]))
        ->merge(collect(config('role_permissions.presets'))->pluck('label'))
        ->filter();

    expect($texts->reject(fn (string $text) => isset($dutch[$text]))->values()->all())->toBe([]);
});

it('grants what a permission requires when a role is saved', function () {
    $admin = adminUser();
    $role = Role::create(['name' => 'Claimers', 'guard_name' => 'web']);

    $this->actingAs($admin)->put(route('roles.update', $role), ['name' => 'Claimers', 'permissions' => ['dataobject.bulk_claim', 'admin.import.manage']]);

    expect($role->refresh()->permissions->pluck('name')->all())->toEqualCanonicalizing([
        'dataobject.bulk_claim', 'dataobject.claim', 'dataobject.read', 'admin.import.manage', 'admin.import.read',
    ]);
});

it('summarises what a role can and cannot do', function () {
    $admin = adminUser();

    $this->actingAs($admin)->get(route('roles.show', Role::findByName('User')))
        ->assertOk()
        ->assertSeeInOrder(['Can', 'Search data', 'Cannot', 'See all values without claiming']);
});

it('still lists a permission that the config does not know', function () {
    expect(app(RolePermissions::class)->groups(['something.new'])['other']['permissions'])->toHaveKey('something.new');
});
