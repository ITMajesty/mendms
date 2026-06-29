<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

use Illuminate\Support\Facades\DB;

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    DB::transaction(function() {
        // Remove Role Settings (id 14)
        DB::table('menus')->where('id', 14)->delete();
        DB::table('menu_role')->where('menu_id', 14)->delete();
        
        // Update orders
        $orderMap = [
            1 => 1,  // Dashboard
            2 => 2,  // Inventory
            3 => 3,  // Battery
            4 => 4,  // Stock In
            5 => 5,  // Stock Out
            6 => 6,  // Claims
            7 => 7,  // Sales Orders
            8 => 8,  // Delivery Orders
            9 => 9,  // Purchase Orders
            10 => 10, // Customers
            11 => 11, // Analytics
            13 => 12, // Scrap Management
            15 => 13, // Returns
            12 => 99, // Users (move to bottom)
        ];

        foreach ($orderMap as $id => $order) {
            DB::table('menus')->where('id', $id)->update(['order' => $order]);
        }
    });
    echo "Menu order updated successfully, Role Settings removed.\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
