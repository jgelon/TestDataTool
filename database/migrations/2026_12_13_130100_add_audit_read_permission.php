<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Existing installations are not re-seeded, so the new permission is added here
     * and given to the roles that hold every permission.
     */
    public function up(): void
    {
        $permission = Permission::findOrCreate('audit.read', 'web');

        Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', ['Super-Admin', 'Admin'])
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Permission::query()->where('name', 'audit.read')->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
