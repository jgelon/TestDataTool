<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Claiming changes who may use an object, which a read-only role should not do. Claims that
 * people already hold stay until they release them or the claims expire.
 */
return new class extends Migration
{
    private const PERMISSIONS = ['dataobject.claim', 'dataobject.bulk_claim'];

    public function up(): void
    {
        $role = Role::query()->where('name', 'ReadOnly')->where('guard_name', 'web')->first();

        // Only what the role has: revoking a permission that does not exist would fail.
        $role?->permissions()->whereIn('name', self::PERMISSIONS)->get()
            ->each(fn ($permission) => $role->revokePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::query()->where('name', 'ReadOnly')->where('guard_name', 'web')->first()
            ?->givePermissionTo('dataobject.claim');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
