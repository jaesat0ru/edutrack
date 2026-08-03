<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@test.com'],
            [
                'name' => 'Admin User',
                'role' => 'Admin',
                'password' => Hash::make('password'),
                
            ]
        );

        User::updateOrCreate(
            ['email' => 'lecturer@test.com'],
            [
                'name' => 'Lecturer User',
                'role' => 'Lecturer',
                'password' => Hash::make('password'),
                
            ]
        );

        User::updateOrCreate(
            ['email' => 'student@test.com'],
            [
                'name' => 'Student User',
                'role' => 'Student',
                'password' => Hash::make('password'),
                
            ]
        );
    }
}