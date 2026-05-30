<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo accounts for local development and portfolio demos.
     * Do not run with default passwords on public production without rotation.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'user@ems.demo'],
            [
                'name' => 'Demo Attendee',
                'password' => Hash::make('Password123!'),
                'is_admin' => false,
                'role' => 'user',
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@ems.demo'],
            [
                'name' => 'Demo Admin',
                'password' => Hash::make('Password123!'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'super@ems.demo'],
            [
                'name' => 'Demo Super Admin',
                'password' => Hash::make('Password123!'),
                'is_admin' => true,
                'role' => 'super_admin',
            ]
        );
    }
}
