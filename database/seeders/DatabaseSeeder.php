<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Area;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed menus first (required for permissions)
        $this->call(MenuSeeder::class);

        // 2. Seed default role permissions
        $this->call(RolePermissionSeeder::class);

        // 3. Seed base areas
        $this->call(CityAreaSeeder::class);
        $areas = Area::all();

        // 4. Seed core users
        $this->seedUsers($areas);
    }

    private function seedUsers($areas): void
    {
        $jakarta = Area::where('name', 'Jakarta')->orWhere('name', 'DKI Jakarta')->first() ?? $areas->first();
        $surabaya = Area::where('name', 'Surabaya')->first() ?? $areas->first();
        $users = [
            // ── God roles ─────────────────────────────────────────
            ['name' => 'Developer',        'username' => 'developer',   'email' => 'dev@majesty.com',         'password' => Hash::make('dev123456'),   'role' => 'developer',        'area_id' => $jakarta->id],
            ['name' => 'Super Admin',      'username' => 'superadmin',  'email' => 'superadmin@majesty.com',  'password' => Hash::make('admin123456'), 'role' => 'superadmin',       'area_id' => $jakarta->id],
        ];

        foreach ($users as $data) {
            User::firstOrCreate(['username' => $data['username']], array_merge($data, ['is_active' => true]));
        }
    }
}
