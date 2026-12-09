<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@testdata.local'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('Admin123!')
            ]
        );

        $admin->assignRole('Super-Admin');

        $user = User::firstOrCreate(
            ['email' => 'user@testdata.local'],
            [
                'name' => 'Normal User',
                'password' => Hash::make('User123!')
            ]
        );

        $user->assignRole('User');
    }
}
