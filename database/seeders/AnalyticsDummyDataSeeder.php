<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\CustomerProfile;
use App\Models\Product;
use App\Models\StockOut;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AnalyticsDummyDataSeeder extends Seeder
{
    public function run()
    {
        // 1. Ensure Areas exist
        $areas = ['Jakarta', 'Surabaya', 'Bandung', 'Medan', 'Semarang', 'Makassar'];
        $areaIds = [];
        foreach ($areas as $a) {
            $areaIds[] = Area::firstOrCreate(['name' => $a])->id;
        }

        // 2. Create DRMs
        $drms = [];
        $drmNames = ['Budi Manager', 'Siti Supervisor', 'Agus Lead'];
        foreach ($drmNames as $name) {
            $drms[] = User::firstOrCreate(
                ['username' => strtolower(str_replace(' ', '.', $name))],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role' => 'DRM',
                    'is_active' => true
                ]
            );
        }

        // 3. Ensure Products exist
        $products = [
            ['name' => 'Enerbion NS60', 'category' => 'Enerbion', 'brand' => 'Enerbion', 'sn_code' => 'EB-NS60'],
            ['name' => 'Enerbion N70', 'category' => 'Enerbion', 'brand' => 'Enerbion', 'sn_code' => 'EB-N70'],
            ['name' => 'Majesty Gold NS40', 'category' => 'Majesty', 'brand' => 'Majesty', 'sn_code' => 'MJ-G-NS40'],
            ['name' => 'Majesty Silver N50', 'category' => 'Majesty', 'brand' => 'Majesty', 'sn_code' => 'MJ-S-N50'],
        ];
        $productIds = [];
        foreach ($products as $p) {
            $productIds[] = Product::firstOrCreate(['name' => $p['name']], $p)->id;
        }

        // 4. Create Customers
        $customerNames = [
            'Toko Aki Berkah', 'Sinar Jaya Battery', 'Medan Aki Center', 
            'Bandung Power', 'Semarang Aki Murah', 'Makassar Battery'
        ];
        
        foreach ($customerNames as $index => $name) {
            $username = strtolower(str_replace(' ', '.', $name));
            $user = User::where('username', $username)->first();

            if (!$user) {
                $user = User::create([
                    'username' => $username,
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role' => 'customer',
                    'is_active' => true,
                    'area_id' => $areaIds[$index % count($areaIds)],
                    'customer_code' => 'ANALYTICS-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT)
                ]);
            }

            // Create or Update Profile
            CustomerProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'drm_id' => $drms[$index % count($drms)]->id,
                    'target_perbulan_1' => rand(50, 200),
                    'alamat' => 'Jl. Dummy No. ' . rand(1, 100),
                    'kontak_owner_telp' => '0812345678' . rand(10, 99),
                    'status' => 'APPROVED'
                ]
            );

            // 5. Generate StockOuts for the last 4 months
            for ($m = 0; $m < 4; $m++) {
                $month = Carbon::now()->subMonths($m);
                // 3-5 sales per month per customer
                $salesCount = rand(3, 5);
                for ($s = 0; $s < $salesCount; $s++) {
                    StockOut::create([
                        'product_id' => $productIds[rand(0, count($productIds) - 1)],
                        'type' => 'REGULAR',
                        'qty' => rand(5, 30),
                        'buyer_id' => $user->id,
                        'sold_date' => $month->copy()->startOfMonth()->addDays(rand(0, 25))->toDateString(),
                        'created_by' => 1, // Admin
                        'invoice_prefix' => 'INV',
                        'invoice_start_number' => rand(100, 900),
                        'invoice_end_number' => rand(901, 999)
                    ]);
                }
            }
        }

        $this->command->info('Analytics Dummy Data Seeded Successfully!');
    }
}
