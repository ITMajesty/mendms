<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DeveloperUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'dev@majesty.com'],
            [
                'name'       => 'Developer',
                'password'   => Hash::make('dev@majesty2026!'),
                'role'       => 'developer',
                'is_active'  => true,
                'area_id'    => null,
            ]
        );

        $this->command->info('✅ Developer user created: dev@majesty.com');
    }
}
