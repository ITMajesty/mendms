<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Developer',
                'username' => 'developer',
                'email' => 'dev@majesty.com',
                'password' => Hash::make('dev123456'),
                'role' => 'developer',
                'is_active' => true,
            ],
            [
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'email' => 'admin@majesty.com',
                'password' => Hash::make('admin123456'),
                'role' => 'superadmin',
                'is_active' => true,
            ],
        ];

        foreach ($users as $data) {
            User::firstOrCreate(['username' => $data['username']], $data);
        }
    }
}
