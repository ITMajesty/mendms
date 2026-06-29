<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CleanProductionSeeder extends Seeder
{
    // Data real dari baca_produk.js — PT Majesty Enerbion Nusantara 04-05-2026
    private array $products = [
        // Car Battery — DC Battery (ENERBION)
        ['name' => 'ENERBION DC 115F51 DRY CHARGE LEAD ACID', 'sn_code' => 'DC-115F51-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 36],
        ['name' => 'ENERBION DC 145G51 DRY CHARGE LEAD ACID', 'sn_code' => 'DC-145G51-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 30],
        ['name' => 'ENERBION DC 190H51 DRY CHARGE LEAD ACID', 'sn_code' => 'DC-190H51-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 76],
        ['name' => 'ENERBION DC 36B20L DRY CHARGE LEAD ACID', 'sn_code' => 'DC-36B20L-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 83],
        ['name' => 'ENERBION DC 36B20R DRY CHARGE LEAD ACID', 'sn_code' => 'DC-36B20R-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 83],
        ['name' => 'ENERBION DC 46B24L DRY CHARGE LEAD ACID', 'sn_code' => 'DC-46B24L-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 255],
        ['name' => 'ENERBION DC 46B24R DRY CHARGE LEAD ACID', 'sn_code' => 'DC-46B24R-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 52],
        ['name' => 'ENERBION DC 48D26R DRY CHARGE LEAD ACID', 'sn_code' => 'DC-48D26R-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 63],
        ['name' => 'ENERBION DC 55D26L DRY CHARGE LEAD ACID', 'sn_code' => 'DC-55D26L-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 78],
        ['name' => 'ENERBION DC 55D26R DRY CHARGE LEAD ACID', 'sn_code' => 'DC-55D26R-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 180],
        ['name' => 'ENERBION DC 65D26L DRY CHARGE LEAD ACID', 'sn_code' => 'DC-65D26L-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 0, 'qty' => 208],
        ['name' => 'ENERBION DC 65D26R DRY CHARGE LEAD ACID', 'sn_code' => 'DC-65D26R-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 0, 'qty' => 210],
        ['name' => 'ENERBION DC 75D31L DRY CHARGE LEAD ACID', 'sn_code' => 'DC-75D31L-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 24],
        ['name' => 'ENERBION DC 75D31R DRY CHARGE LEAD ACID', 'sn_code' => 'DC-75D31R-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 154],
        ['name' => 'ENERBION DC 95E41 DRY CHARGE LEAD ACID', 'sn_code' => 'DC-95E41-E', 'category' => 'DC Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 18],
        // Car Battery — MF Battery (ENERBION)
        ['name' => 'ENERBION MF 115F1 LEAD ACID', 'sn_code' => 'MF-115F1-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 78],
        ['name' => 'ENERBION MF 145G51 LEAD ACID', 'sn_code' => 'MF-145G51-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 55],
        ['name' => 'ENERBION MF 190H52 LEAD ACID', 'sn_code' => 'MF-190H52-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 0],
        ['name' => 'ENERBION MF 46B19L LEAD ACID', 'sn_code' => 'MF-46B19L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 77],
        ['name' => 'ENERBION MF 46B19R LEAD ACID', 'sn_code' => 'MF-46B19R-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 33],
        ['name' => 'ENERBION MF 55B24L LEAD ACID', 'sn_code' => 'MF-55B24L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 73],
        ['name' => 'ENERBION MF 55B24LS LEAD ACID', 'sn_code' => 'MF-55B24LS-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 1],
        ['name' => 'ENERBION MF 55B24R LEAD ACID', 'sn_code' => 'MF-55B24R-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 116],
        ['name' => 'ENERBION MF 55D23L LEAD ACID', 'sn_code' => 'MF-55D23L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 82],
        ['name' => 'ENERBION MF 80D23L LEAD ACID', 'sn_code' => 'MF-80D23L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 1],
        ['name' => 'ENERBION MF 80D26L LEAD ACID', 'sn_code' => 'MF-80D26L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 74],
        ['name' => 'ENERBION MF 80D26R LEAD ACID', 'sn_code' => 'MF-80D26R-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 3],
        ['name' => 'ENERBION MF 95D31L LEAD ACID', 'sn_code' => 'MF-95D31L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 27],
        ['name' => 'ENERBION MF 95D31R LEAD ACID', 'sn_code' => 'MF-95D31R-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 1],
        ['name' => 'ENERBION MF 95E41 LEAD ACID', 'sn_code' => 'MF-95ER41-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 12],
        ['name' => 'ENERBION MF DIN100L LEAD ACID', 'sn_code' => 'MF-DIN100L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 79],
        ['name' => 'ENERBION MF DIN45L LEAD ACID', 'sn_code' => 'MF-DIN45L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 37],
        ['name' => 'ENERBION MF DIN62L LEAD ACID', 'sn_code' => 'MF-DIN62L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 6],
        ['name' => 'ENERBION MF DIN65L LEAD ACID', 'sn_code' => 'MF-DIN65L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 149],
        ['name' => 'ENERBION MF DIN75L LEAD ACID', 'sn_code' => 'MF-DIN75L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 127],
        ['name' => 'ENERBION MF DIN80L LEAD ACID', 'sn_code' => 'MF-DIN80L-E', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 64],
        ['name' => 'ENERBION MF M24R I-STOP', 'sn_code' => 'MF-M24R-ISTOP', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 0],
        ['name' => 'ENERBION MF Q85L I-STOP', 'sn_code' => 'MF-Q85-ISTOP', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 8],
        ['name' => 'ENERBION MF S95L I-STOP', 'sn_code' => 'MF-S95-ISTOP', 'category' => 'MF Battery', 'warranty_months' => 18, 'min_stock' => 10, 'qty' => 0],
        // Car Battery — Xinergy MF Battery
        ['name' => 'XINERGY MF 115F51 LEAD ACID', 'sn_code' => 'MF-115F51-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 7],
        ['name' => 'XINERGY MF 145G51 LEAD ACID', 'sn_code' => 'MF-145G51-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 0],
        ['name' => 'XINERGY MF 190H52 LEAD ACID', 'sn_code' => 'MF-190H52-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 143],
        ['name' => 'XINERGY MF 36B20L LEAD ACID', 'sn_code' => 'MF-36B20L-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 0],
        ['name' => 'XINERGY MF 36B20R LEAD ACID', 'sn_code' => 'MF-36B20R-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 0],
        ['name' => 'XINERGY MF 46B24L LEAD ACID', 'sn_code' => 'MF-46B24L-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 122],
        ['name' => 'XINERGY MF 46B24LS LEAD ACID', 'sn_code' => 'MF-46B24LS-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 0],
        ['name' => 'XINERGY MF 46B24R LEAD ACID', 'sn_code' => 'MF-46B24R-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 72],
        ['name' => 'XINERGY MF 55D23L LEAD ACID', 'sn_code' => 'MF-55D23L-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 95],
        ['name' => 'XINERGY MF 55D26L LEAD ACID', 'sn_code' => 'MF-55D26L-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 152],
        ['name' => 'XINERGY MF 55D26R LEAD ACID', 'sn_code' => 'MF-55D26R-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 36],
        ['name' => 'XINERGY MF 75D31L LEAD ACID', 'sn_code' => 'MF-75D31L-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 126],
        ['name' => 'XINERGY MF 75D31R LEAD ACID', 'sn_code' => 'MF-75D31R-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 37],
        ['name' => 'XINERGY MF 95E41 LEAD ACID', 'sn_code' => 'MF-95E41-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 5],
        ['name' => 'XINERGY MF DIN62L LEAD ACID', 'sn_code' => 'MF-DIN62L-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 92],
        ['name' => 'XINERGY MF DIN72L LEAD ACID', 'sn_code' => 'MF-DIN72L-X', 'category' => 'Xinergy MF Battery', 'warranty_months' => 12, 'min_stock' => 10, 'qty' => 77],
        // Motor Battery — Xinergy
        ['name' => 'XINERGY XTZ-5S LEAD ACID', 'sn_code' => 'MF-XTZ5S-X', 'category' => 'Motor Battery', 'warranty_months' => 6, 'min_stock' => 10, 'qty' => 8584],
        ['name' => 'XINERGY XTZ-6V LEAD ACID', 'sn_code' => 'MF-XTZ6V-X', 'category' => 'Motor Battery', 'warranty_months' => 6, 'min_stock' => 10, 'qty' => 1386],
    ];

    public function run(): void
    {
        $this->command->info('🧹 Membersihkan database (kecuali users)...');
        $this->cleanDatabase();

        $this->command->info('🌱 Seeding menus...');
        $this->call([MenuSeeder::class]);

        $this->command->info('👤 Seeding users...');
        $users = $this->seedUsers();

        $this->command->info('📦 Seeding ' . count($this->products) . ' produk dari data Excel...');
        $products = $this->seedProducts();

        $this->command->info('📥 Seeding stock-in & inventory items...');
        $this->seedStockIn($products, $users['warehouse']);

        $total = array_sum(array_column($this->products, 'qty'));
        $this->command->info("✅ Selesai! {$total} inventory items dibuat untuk " . count($this->products) . " produk.");
    }

    private function cleanDatabase(): void
    {
        DB::statement('SET session_replication_role = replica');
        foreach ([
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
            'personal_access_tokens',
            'cache',
        ] as $table) {
            try {
                DB::table($table)->truncate();
            } catch (\Exception $e) {
                $this->command->warn("Skip: {$table}");
            }
        }
        DB::statement('SET session_replication_role = DEFAULT');
    }

    private function seedUsers(): array
    {
        $jakarta = Area::create(['name' => 'Jakarta']);
        $surabaya = Area::create(['name' => 'Surabaya']);
        $bandung = Area::create(['name' => 'Bandung']);
        Area::create(['name' => 'Medan']);
        Area::create(['name' => 'Semarang']);

        $defs = [
            ['name' => 'Superadmin Majesty', 'username' => 'superadmin_majesty', 'email' => 'superadmin@majesty.com', 'role' => 'superadmin', 'area' => $jakarta],
            ['name' => 'Admin Biasa', 'username' => 'admin_biasa', 'email' => 'admin@majesty.com', 'role' => 'admin', 'area' => $jakarta],
            ['name' => 'Warehouse Operator', 'username' => 'warehouse_operator', 'email' => 'warehouse@majesty.com', 'role' => 'warehouse', 'area' => $jakarta],
            ['name' => 'Sales Area Jakarta', 'username' => 'sales_area_jakarta', 'email' => 'sales.jkt@majesty.com', 'role' => 'DRM', 'area' => $jakarta],
            ['name' => 'Sales Area Surabaya', 'username' => 'sales_area_surabaya', 'email' => 'sales.sby@majesty.com', 'role' => 'DRM', 'area' => $surabaya],
            ['name' => 'Sales Manager', 'username' => 'sales_manager', 'email' => 'manager@majesty.com', 'role' => 'DDM', 'area' => $jakarta],
            ['name' => 'Toko Jaya Motor', 'username' => 'jaya_motor', 'email' => 'jaya.motor@majesty.com', 'role' => 'customer', 'area' => $jakarta],
            ['name' => 'Bengkel Cahaya', 'username' => 'bengkel_cahaya', 'email' => 'bengkel.cahaya@majesty.com', 'role' => 'customer', 'area' => $surabaya],
            ['name' => 'Toko Baterai Sejahtera', 'username' => 'baterai_sejahtera', 'email' => 'baterai.sejahtera@majesty.com', 'role' => 'customer', 'area' => $bandung],
            ['name' => 'Admin Accounting', 'username' => 'admin_accounting', 'email' => 'accounting@majesty.com', 'role' => 'admin_accounting', 'area' => $jakarta],
            ['name' => 'Direktur Utama', 'username' => 'direktur_utama', 'email' => 'direktur@majesty.com', 'role' => 'direktur', 'area' => $jakarta],
            ['name' => 'Developer Majesty', 'username' => 'developer_majesty', 'email' => 'dev@majesty.com', 'role' => 'developer', 'area' => $jakarta],
        ];

        $created = [];
        foreach ($defs as $d) {
            $user = User::create([
                'name'          => $d['name'],
                'username'      => $d['username'],
                'email'         => $d['email'],
                'password'      => Hash::make('password'),
                'role'          => $d['role'],
                'area_id'       => $d['area']->id,
                'is_active'     => true,
                'customer_code' => $d['role'] === 'customer' ? User::generateCustomerCode() : null,
            ]);
            $created[$d['role']] = $user;

            if ($user->role === 'customer') {
                \App\Models\CustomerProfile::create([
                    'user_id' => $user->id,
                    'drm_id' => User::where('role', 'DRM')->first()?->id,
                    'nama_pt' => $user->name,
                    'alamat' => 'Alamat ' . $user->name,
                    'brand_enerbion' => true,
                    'brand_xinergy' => true,
                    'status' => 'APPROVED',
                ]);
            }
        }

        return ['warehouse' => $created['warehouse']];
    }

    private function seedProducts(): array
    {
        $out = [];
        foreach ($this->products as $p) {
            $brand = 'Lainnya';
            if (stripos($p['name'], 'ENERBION') !== false) {
                $brand = 'Enerbion';
            } elseif (stripos($p['name'], 'XINERGY') !== false) {
                $brand = 'Xinergy';
            }

            $out[] = Product::create([
                'name' => $p['name'],
                'sn_code' => $p['sn_code'],
                'category' => $p['category'],
                'brand' => $brand,
                'warranty_months' => $p['warranty_months'],
                'min_stock' => $p['min_stock'],
                'target_monthly' => 0,
                'description' => $p['name'] . ' — ' . $p['category'],
            ]);
        }
        return $out;
    }

    private function seedStockIn(array $products, User $warehouse): void
    {
        $sources = ['Gudang Pusat Jakarta', 'Supplier PT Yuasa Indonesia', 'Supplier PT GS Battery', 'Gudang Cabang Surabaya'];

        foreach ($products as $i => $product) {
            $data = $this->products[$i];
            $qty = $data['qty'];
            $source = $sources[$i % count($sources)];

            // produk dengan stok 0 tetap buat StockIn qty=0, tidak buat inventory items
            $stockIn = StockIn::create([
                'product_id' => $product->id,
                'qty' => $qty,
                'source' => $source,
                'received_date' => Carbon::now()->subDays(rand(7, 90)),
                'created_by' => $warehouse->id,
                'notes' => 'Import awal — ' . $product->name,
            ]);

            if ($qty === 0)
                continue;

            for ($j = 1; $j <= $qty; $j++) {
                InventoryItem::create([
                    'product_id' => $product->id,
                    'invoice_number' => '-',
                    'serial_number' => '-',
                    'status' => 'AVAILABLE',
                    'stock_in_id' => $stockIn->id,
                ]);
            }
        }
    }
}
