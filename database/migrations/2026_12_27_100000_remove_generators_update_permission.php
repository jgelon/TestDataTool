<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * generators.update never protected anything: there is nothing about a generator to edit.
 * Deleting the permission also takes it away from roles and users.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::query()->where('name', 'generators.update')->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::findOrCreate('generators.update', 'web');
    }
};
