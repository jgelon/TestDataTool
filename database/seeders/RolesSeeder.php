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
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
            ]);
        }

        $admin = Role::firstOrCreate([
            'name' => 'Admin',
        ]);

        $manager = Role::firstOrCreate([
            'name' => 'Manager',
        ]);

        $user = Role::firstOrCreate([
            'name' => 'User',
        ]);

        $readonly = Role::firstOrCreate([
            'name' => 'ReadOnly',
        ]);

        $admin->givePermissionTo(Permission::all());

        $manager->givePermissionTo([
            'datatype.view',
            'dataobject.view',
            'dataobject.create',
            'dataobject.update',
        ]);

        $user->givePermissionTo([
            'dataobject.view',
            'dataobject.create',
        ]);

        $readonly->givePermissionTo([
            'dataobject.view',
        ]);
    }
}