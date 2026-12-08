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
            'datatype.view',
            'datatype.create',
            'datatype.update',
            'datatype.delete',

            'dataobject.view',
            'dataobject.create',
            'dataobject.update',
            'dataobject.delete',

            'user.view',
            'user.create',
            'user.update',
            'user.delete',

            'role.view',
            'role.create',
            'role.update',
            'role.delete'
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
            'datatype.view',
            'dataobject.view',
        ]);

        $readonly->givePermissionTo([
            'dataobject.view',
        ]);
    }
}