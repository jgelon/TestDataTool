<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'datatype.read',
            'datatype.create',
            'datatype.update',
            'datatype.delete',

            'dataobject.read',
            'dataobject.create',
            'dataobject.update',
            'dataobject.delete',
            'dataobject.search',
            'dataobject.claim',
            'dataobject.view_values',
            // Mass actions on ticked objects, apart from the single-object permissions.
            'dataobject.bulk_claim',
            'dataobject.bulk_delete',

            'user.read',
            'user.create',
            'user.update',
            'user.delete',

            'role.read',
            'role.create',
            'role.update',
            'role.delete',

            'audit.read',

            'admin.claim.read',
            'admin.claim.delete',

            'admin.import.read',
            'admin.import.manage',

            'generators.read',
            'generators.create',
            'generators.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
            ]);
        }

        $superAdmin = Role::firstOrCreate([
            'name' => 'Super-Admin',
        ]);

        $admin = Role::firstOrCreate([
            'name' => 'Admin',
        ]);

        $user = Role::firstOrCreate([
            'name' => 'User',
        ]);

        $readonly = Role::firstOrCreate([
            'name' => 'ReadOnly',
        ]);

        $superAdmin->givePermissionTo(Permission::all());

        $admin->givePermissionTo(Permission::all());

        $user->givePermissionTo([
            'datatype.read',
            'dataobject.read',
            'dataobject.search',
            'dataobject.claim',
            'generators.read',
            'generators.create',
        ]);

        $readonly->givePermissionTo([
            'dataobject.read',
            'dataobject.search',
            'dataobject.claim',
            'generators.read',
        ]);
    }
}
