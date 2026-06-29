<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

use Illuminate\Support\Facades\DB;

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $menus = [
        ['id' => 1, 'name' => 'Dashboard', 'icon' => 'LayoutDashboard', 'route' => '/dashboard', 'order' => 1],
        ['id' => 2, 'name' => 'Inventory', 'icon' => 'Package', 'route' => '/inventory', 'order' => 2],
        ['id' => 3, 'name' => 'Battery', 'icon' => 'Package', 'route' => '/battery', 'order' => 3],
        ['id' => 4, 'name' => 'Stock In', 'icon' => 'ArrowDownToLine', 'route' => '/stock-in', 'order' => 4],
        ['id' => 5, 'name' => 'Stock Out', 'icon' => 'ArrowUpFromLine', 'route' => '/stock-out', 'order' => 5],
        ['id' => 6, 'name' => 'Claims', 'icon' => 'ClipboardList', 'route' => '/claims', 'order' => 6],
        ['id' => 7, 'name' => 'Sales Orders', 'icon' => 'ShoppingCart', 'route' => '/sales-orders', 'order' => 7],
        ['id' => 8, 'name' => 'Delivery Orders', 'icon' => 'Truck', 'route' => '/delivery-orders', 'order' => 8],
        ['id' => 9, 'name' => 'Purchase Orders', 'icon' => 'FileText', 'route' => '/purchase-orders', 'order' => 9],
        ['id' => 10, 'name' => 'Customers', 'icon' => 'Users', 'route' => '/customers', 'order' => 10],
        ['id' => 11, 'name' => 'Analytics', 'icon' => 'LineChart', 'route' => '/analytics', 'order' => 11],
        ['id' => 13, 'name' => 'Scrap Management', 'icon' => 'Recycle', 'route' => '/scrap-management', 'order' => 12],
        ['id' => 15, 'name' => 'Returns', 'icon' => 'CornerDownLeft', 'route' => '/returns', 'order' => 13],
        ['id' => 12, 'name' => 'Users', 'icon' => 'Users', 'route' => '/users', 'order' => 99],
    ];

    DB::transaction(function() use ($menus) {
        foreach ($menus as $m) {
            DB::table('menus')->updateOrInsert(['id' => $m['id']], array_merge($m, [
                'created_at' => now(),
                'updated_at' => now()
            ]));
        }
        // Ensure id 14 is gone
        DB::table('menus')->where('id', 14)->delete();
    });
    echo "Database menus fixed successfully.\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
