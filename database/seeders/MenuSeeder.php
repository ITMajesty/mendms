<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Menu;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menus = [
            ['name' => 'Dashboard',         'icon' => 'LayoutDashboard', 'route' => '/dashboard',         'order' => 1],
            ['name' => 'Inventory',          'icon' => 'Package',         'route' => '/inventory',          'order' => 2],
            ['name' => 'Battery',            'icon' => 'BatteryCharging', 'route' => '/battery',            'order' => 3],
            ['name' => 'Stock In',           'icon' => 'PackagePlus',     'route' => '/stock-in',           'order' => 4],
            ['name' => 'Stock Out',          'icon' => 'PackageMinus',    'route' => '/stock-out',          'order' => 5],
            ['name' => 'Claims',             'icon' => 'AlertCircle',     'route' => '/claims',             'order' => 6],
            ['name' => 'Sales Orders',       'icon' => 'ShoppingCart',    'route' => '/sales-orders',       'order' => 7],
            ['name' => 'Delivery Orders',    'icon' => 'Truck',           'route' => '/delivery-orders',    'order' => 8],
            ['name' => 'Purchase Orders',    'icon' => 'ClipboardList',   'route' => '/purchase-orders',    'order' => 9],
            ['name' => 'Customers',          'icon' => 'Users',           'route' => '/customers',          'order' => 10],
            ['name' => 'Analytics',          'icon' => 'BarChart2',       'route' => '/analytics',          'order' => 11],
            ['name' => 'Market Targets',     'icon' => 'Target',          'route' => '/targets',            'order' => 12],
            ['name' => 'Scrap Management',   'icon' => 'Trash2',          'route' => '/scrap-management',   'order' => 13],
            ['name' => 'Returns',            'icon' => 'RotateCcw',       'route' => '/returns',            'order' => 14],
            ['name' => 'Brands',             'icon' => 'Tags',            'route' => '/brands',            'order' => 15],
            ['name' => 'Users',              'icon' => 'UserCog',         'route' => '/users',              'order' => 99],
            ['name' => 'Audit Log',          'icon' => 'ScrollText',      'route' => '/audit-logs',         'order' => 100],
        ];

        foreach ($menus as $menu) {
            Menu::firstOrCreate(['name' => $menu['name']], array_merge($menu, ['is_active' => true]));
        }
    }
}
