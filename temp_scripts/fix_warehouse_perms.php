<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

use Illuminate\Support\Facades\DB;
use App\Models\Menu;

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

function fixWarehousePerms() {
    $role = 'warehouse';
    
    // 1. Get relevant menus
    $inventoryMenu = Menu::where('route', '/inventory')->first();
    $doMenu = Menu::where('route', '/delivery-orders')->first();
    $claimsMenu = Menu::where('route', '/claims')->first();
    $stockOutMenu = Menu::where('route', '/stock-out')->first();

    $menus = [
        $inventoryMenu,
        $doMenu,
        $claimsMenu,
        $stockOutMenu
    ];

    foreach ($menus as $menu) {
        if (!$menu) continue;
        
        DB::table('role_menu_permissions')->updateOrInsert(
            ['role' => $role, 'menu_id' => $menu->id],
            [
                'can_read' => true,
                'can_create' => true,
                'can_update' => true,
                'can_delete' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        echo "Updated permissions for $role on menu: " . $menu->name . "\n";
    }
}

fixWarehousePerms();
echo "Done fixing warehouse permissions.\n";
