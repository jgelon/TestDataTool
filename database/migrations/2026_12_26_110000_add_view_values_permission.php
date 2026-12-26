<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::findOrCreate('dataobject.view_values', 'web');

        // Whoever can create or change objects works with their values. Roles that only read do not get it.
        Role::query()
            ->where('guard_name', 'web')
            ->with('permissions')
            ->get()
            ->filter(fn (Role $role) => in_array($role->name, ['Super-Admin', 'Admin'], true)
                || $role->permissions->whereIn('name', ['dataobject.create', 'dataobject.update'])->isNotEmpty())
            ->each(fn (Role $role) => $role->givePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'dataobject.view_values')->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
