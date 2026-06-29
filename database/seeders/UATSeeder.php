<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UATSeeder extends Seeder
{
    /**
     * Run the database seeds for UAT.
     * This seeder clears all operational data but keeps essential configuration (Users & Menus).
     */
    public function run(): void
    {
        $this->command->info('🚀 Preparing database for UAT (User Acceptance Testing)...');

        $this->cleanDatabase();

        $this->command->info('🌱 Seeding essential menus...');
        $this->call([MenuSeeder::class]);

        $this->command->info('👤 Seeding essential users for testing...');
        $this->seedEssentialData();

        $this->command->info('✅ UAT environment is ready! operational tables are now empty.');
    }

    /**
     * Truncate all tables except migrations and essentials.
     */
    private function cleanDatabase(): void
    {
        // Disable foreign key checks for truncation
        Schema::disableForeignKeyConstraints();

        $tables = [
            'audit_logs',
            'notifications',
            'scrap_settlements',
            'return_orders',
            'delivery_orders',
            'sales_orders',
            'purchase_orders',
            'claims',
            'inventory_items',
            'stock_outs',
            'stock_ins',
            'products',
            'menus',
            'customer_profiles',
            'areas',
            'users',
            'personal_access_tokens',
            'cache',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
                $this->command->line("Truncated table: <info>{$table}</info>");
            }
        }

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Seed areas and essential user accounts.
     */
    private function seedEssentialData(): void
    {
        // 1. Seed Areas using comprehensive seeder
        $this->call(CityAreaSeeder::class);
        
        $jakarta  = Area::where('name', 'Jakarta')->orWhere('name', 'DKI Jakarta')->first() ?? Area::first();
        $surabaya = Area::where('name', 'Surabaya')->first() ?? Area::first();

        // 2. Seed Essential Accounts (Password is always 'password')
        $userAccounts = [
            ['name' => 'Superadmin Majesty',     'username' => 'superadmin',       'email' => 'superadmin@majesty.com',     'role' => 'superadmin',        'area' => $jakarta],
            ['name' => 'PT Reka Mili Persada',   'username' => 'reka',             'email' => 'reka@gmail.com',             'role' => 'customer',          'area' => $jakarta],
            ['name' => 'Edi',                    'username' => 'direktur',         'email' => 'direktur@majesty.co.id',     'role' => 'direktur',          'area' => $jakarta],
            ['name' => 'Hendra',                 'username' => 'ddm',              'email' => 'ddm@majesty.co.id',          'role' => 'DDM',               'area' => $jakarta],
            ['name' => 'Indri',                  'username' => 'drm_2',            'email' => 'drm2@majesty.co.id',         'role' => 'DRM',               'area' => $jakarta],
            ['name' => 'Adel',                   'username' => 'drm_1',            'email' => 'drm1@majesty.co.id',         'role' => 'DRM',               'area' => $jakarta],
            ['name' => 'Ana',                    'username' => 'accounting',       'email' => 'accounting@majesty.co.id',   'role' => 'admin_accounting',  'area' => $jakarta],
            ['name' => 'Agus',                   'username' => 'warehouse',        'email' => 'warehouse@majesty.co.id',    'role' => 'warehouse',         'area' => $jakarta],
            ['name' => 'Vina',                   'username' => 'operasional',      'email' => 'operasional@majesty.co.id',  'role' => 'operasional',       'area' => $jakarta],
            ['name' => 'Developer Majesty',      'username' => 'developer',        'email' => 'dev@majesty.com',            'role' => 'developer',         'area' => $jakarta],
        ];

        foreach ($userAccounts as $acc) {
            $user = User::create([
                'name'          => $acc['name'],
                'username'      => $acc['username'],
                'email'         => $acc['email'],
                'password'      => Hash::make('password'),
                'role'          => $acc['role'],
                'area_id'       => $acc['area']->id,
                'is_active'     => true,
                'customer_code' => $acc['role'] === 'customer' ? User::generateCustomerCode() : null,
            ]);

            if ($user->role === 'customer') {
                \App\Models\CustomerProfile::create([
                    'user_id' => $user->id,
                    'drm_id' => User::where('role', 'DRM')->first()?->id,
                    'nama_pt' => $user->name,
                    'alamat' => 'Alamat Reka Mili Persada',
                    'brand_enerbion' => true,
                    'brand_xinergy' => true,
                    'status' => 'APPROVED',
                ]);
            }

            $this->command->line("Created Account: <comment>{$acc['email']}</comment> (Role: {$acc['role']})");
        }
    }
}
