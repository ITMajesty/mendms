<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seeding default role permissions based on ERP permission matrix.
     * Shorthand: R=read, C=create, U=update, D=delete, A=approve, Rj=reject, P=print, I=import, E=export, Up=upload, EL=edit_locked
     */
    public function run(): void
    {
        $menus = Menu::all()->keyBy('name');

        // Permission matrix per ERP Section 6
        // Format: [can_read, can_create, can_update, can_delete, can_approve, can_reject, can_print, can_import, can_export, can_upload, can_edit_locked]
        $matrix = [
            'developer' => [
                'Dashboard'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Inventory'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Battery'         => [1,1,1,1,1,1,1,1,1,1,1],
                'Stock In'        => [1,1,1,1,1,1,1,1,1,1,1],
                'Stock Out'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Claims'          => [1,1,1,1,1,1,1,1,1,1,1],
                'Sales Orders'    => [1,1,1,1,1,1,1,1,1,1,1],
                'Delivery Orders' => [1,1,1,1,1,1,1,1,1,1,1],
                'Purchase Orders' => [1,1,1,1,1,1,1,1,1,1,1],
                'Customers'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Analytics'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Market Targets'  => [1,1,1,1,1,1,1,1,1,1,1],
                'Scrap Management'=> [1,1,1,1,1,1,1,1,1,1,1],
                'Returns'         => [1,1,1,1,1,1,1,1,1,1,1],
                'Brands'          => [1,1,1,1,0,0,0,0,0,0,0],
                'Users'           => [1,1,1,1,1,1,1,1,1,1,1],
                'Audit Log'       => [1,1,1,1,1,1,1,1,1,1,1],
            ],
            'superadmin' => [
                'Dashboard'       => [1,1,1,0,1,1,1,1,1,1,1],
                'Inventory'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Battery'         => [1,1,1,1,1,1,1,1,1,1,1],
                'Stock In'        => [1,1,1,0,1,1,1,1,1,1,1],
                'Stock Out'       => [1,1,1,0,1,1,1,1,1,1,1],
                'Claims'          => [1,1,1,0,1,1,1,1,1,1,1],
                'Sales Orders'    => [1,1,1,0,1,1,1,1,1,1,1],
                'Delivery Orders' => [1,1,1,0,1,1,1,1,1,1,1],
                'Purchase Orders' => [1,1,1,0,1,1,1,1,1,1,1],
                'Customers'       => [1,1,1,0,1,1,1,1,1,1,1],
                'Analytics'       => [1,1,1,0,1,1,1,1,1,1,1],
                'Market Targets'  => [1,1,1,0,1,1,1,1,1,1,1],
                'Scrap Management'=> [1,1,1,0,1,1,1,1,1,1,1],
                'Returns'         => [1,1,1,0,1,1,1,1,1,1,1],
                'Brands'          => [1,1,1,1,0,0,0,0,0,0,0],
                'Users'           => [1,1,1,0,1,1,1,1,1,1,1],
                'Audit Log'       => [1,0,0,0,0,0,0,0,1,0,0],
            ],
            'direktur' => [
                'Dashboard'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Inventory'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Battery'         => [1,1,1,1,1,1,1,1,1,1,1],
                'Stock In'        => [1,1,1,1,1,1,1,1,1,1,1],
                'Stock Out'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Claims'          => [1,1,1,1,1,1,1,1,1,1,1],
                'Sales Orders'    => [1,1,1,1,1,1,1,1,1,1,1],
                'Delivery Orders' => [1,1,1,1,1,1,1,1,1,1,1],
                'Purchase Orders' => [1,1,1,1,1,1,1,1,1,1,1],
                'Customers'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Analytics'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Market Targets'  => [1,1,1,1,1,1,1,1,1,1,1],
                'Scrap Management'=> [1,1,1,1,1,1,1,1,1,1,1],
                'Returns'         => [1,1,1,1,1,1,1,1,1,1,1],
                'Brands'          => [1,1,1,1,0,0,0,0,0,0,0],
                'Users'           => [1,1,1,1,1,1,1,1,1,1,1],
                'Audit Log'       => [0,0,0,0,0,0,0,0,0,0,0],
            ],
            'admin_accounting' => [
                'Dashboard'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Inventory'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Battery'         => [1,1,1,1,1,1,1,1,1,1,1],
                'Stock In'        => [1,1,1,1,1,1,1,1,1,1,1],
                'Stock Out'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Claims'          => [1,1,1,1,1,1,1,1,1,1,1],
                'Sales Orders'    => [1,1,1,1,1,1,1,1,1,1,1],
                'Delivery Orders' => [1,1,1,1,1,1,1,1,1,1,1],
                'Purchase Orders' => [1,1,1,1,1,1,1,1,1,1,1],
                'Customers'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Analytics'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Market Targets'  => [1,1,1,1,1,1,1,1,1,1,1],
                'Scrap Management'=> [1,1,1,1,1,1,1,1,1,1,1],
                'Returns'         => [1,1,1,1,1,1,1,1,1,1,1],
                'Users'           => [1,1,1,1,1,1,1,1,1,1,1],
                'Audit Log'       => [0,0,0,0,0,0,0,0,0,0,0],
            ],
            'warehouse' => [
                'Dashboard'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Inventory'       => [1,1,0,0,0,0,0,0,1,0,0],
                'Battery'         => [0,0,0,0,0,0,0,0,0,0,0],
                'Stock In'        => [1,1,1,1,0,0,0,1,1,1,0],
                'Stock Out'       => [1,1,1,1,0,0,0,0,1,0,0],
                'Claims'          => [1,0,1,1,0,0,0,0,0,0,0],
                'Sales Orders'    => [1,0,1,1,0,0,0,0,0,0,0],
                'Delivery Orders' => [1,0,0,0,0,0,0,0,0,1,0],
                'Purchase Orders' => [0,0,0,0,0,0,0,0,0,0,0],
                'Customers'       => [0,0,0,0,0,0,0,0,0,0,0],
                'Analytics'       => [0,0,0,0,0,0,0,0,0,0,0],
                'Market Targets'  => [0,0,0,0,0,0,0,0,0,0,0],
                'Scrap Management'=> [0,0,0,0,0,0,0,0,0,0,0],
                'Returns'         => [0,0,0,0,0,0,0,0,0,0,0],
                'Users'           => [0,0,0,0,0,0,0,0,0,0,0],
                'Audit Log'       => [0,0,0,0,0,0,0,0,0,0,0],
            ],
            'DDM' => [
                'Dashboard'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Inventory'       => [1,0,0,0,0,0,0,0,0,0,0],
                'Battery'         => [1,0,0,0,0,0,0,0,0,0,0],
                'Stock In'        => [0,0,0,0,0,0,0,0,0,0,0],
                'Stock Out'       => [0,0,0,0,0,0,0,0,0,0,0],
                'Claims'          => [0,0,0,0,0,0,0,0,0,0,0],
                'Sales Orders'    => [0,0,0,0,0,0,0,0,0,0,0],
                'Delivery Orders' => [0,0,0,0,0,0,0,0,0,0,0],
                'Purchase Orders' => [0,0,0,0,0,0,0,0,0,0,0],
                'Customers'       => [1,1,1,1,1,1,1,1,1,0,0],
                'Analytics'       => [1,0,0,0,0,0,0,0,1,0,0],
                'Market Targets'  => [0,0,0,0,0,0,0,0,0,0,0],
                'Scrap Management'=> [0,0,0,0,0,0,0,0,0,0,0],
                'Returns'         => [0,0,0,0,0,0,0,0,0,0,0],
                'Users'           => [0,0,0,0,0,0,0,0,0,0,0],
                'Audit Log'       => [0,0,0,0,0,0,0,0,0,0,0],
            ],
            'DRM' => [
                'Dashboard'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Inventory'       => [1,0,0,0,0,0,0,0,0,0,0],
                'Battery'         => [1,0,0,0,0,0,0,0,0,0,0],
                'Stock In'        => [0,0,0,0,0,0,0,0,0,0,0],
                'Stock Out'       => [0,0,0,0,0,0,0,0,0,0,0],
                'Claims'          => [1,1,1,1,0,0,1,0,1,0,0],
                'Sales Orders'    => [1,1,1,1,0,0,1,0,1,0,0],
                'Delivery Orders' => [0,0,0,0,0,0,0,0,0,0,0],
                'Purchase Orders' => [0,0,0,0,0,0,0,0,0,0,0],
                'Customers'       => [1,0,0,0,0,0,1,0,1,0,0],
                'Analytics'       => [1,0,0,0,0,0,1,0,1,0,0],
                'Market Targets'  => [1,0,0,0,0,0,0,0,0,0,0],
                'Scrap Management'=> [1,1,1,1,0,0,1,0,1,1,0],
                'Returns'         => [1,1,1,1,0,0,1,0,1,0,0],
                'Users'           => [0,0,0,0,0,0,0,0,0,0,0],
                'Audit Log'       => [0,0,0,0,0,0,0,0,0,0,0],
            ],
            'operasional' => [
                'Dashboard'       => [1,0,0,0,0,0,0,0,0,0,0],
                'Inventory'       => [1,0,0,0,0,0,0,0,0,0,0],
                'Battery'         => [0,0,0,0,0,0,0,0,0,0,0],
                'Stock In'        => [0,0,0,0,0,0,0,0,0,0,0],
                'Stock Out'       => [0,0,0,0,0,0,0,0,0,0,0],
                'Claims'          => [1,0,1,1,1,1,0,0,1,0,0],
                'Sales Orders'    => [1,0,1,1,0,0,0,0,0,0,0],
                'Delivery Orders' => [1,0,1,1,1,1,0,0,1,0,0],
                'Purchase Orders' => [0,0,0,0,0,0,0,0,0,0,0],
                'Customers'       => [1,0,1,1,1,1,0,0,0,0,0],
                'Analytics'       => [0,0,0,0,0,0,0,0,0,0,0],
                'Market Targets'  => [0,0,0,0,0,0,0,0,0,0,0],
                'Scrap Management'=> [0,0,0,0,0,0,0,0,0,0,0],
                'Returns'         => [1,1,1,1,1,1,0,0,1,0,0],
                'Users'           => [0,0,0,0,0,0,0,0,0,0,0],
                'Audit Log'       => [0,0,0,0,0,0,0,0,0,0,0],
            ],
            'customer' => [
                'Dashboard'       => [1,1,1,1,1,1,1,1,1,1,1],
                'Inventory'       => [1,0,0,0,0,0,0,0,0,0,0],
                'Battery'         => [1,1,1,1,0,0,0,0,0,0,0],
                'Stock In'        => [0,0,0,0,0,0,0,0,0,0,0],
                'Stock Out'       => [0,0,0,0,0,0,0,0,0,0,0],
                'Claims'          => [1,1,0,0,0,0,0,0,0,1,0],
                'Sales Orders'    => [1,1,0,0,0,0,0,0,0,0,0],
                'Delivery Orders' => [1,0,0,0,0,0,0,0,0,0,0],
                'Purchase Orders' => [0,0,0,0,0,0,0,0,0,0,0],
                'Customers'       => [0,0,0,0,0,0,0,0,0,0,0],
                'Analytics'       => [1,0,0,0,0,0,0,0,0,0,0],
                'Market Targets'  => [0,0,0,0,0,0,0,0,0,0,0],
                'Scrap Management'=> [1,1,1,1,0,0,0,0,0,1,0],
                'Returns'         => [1,1,1,1,0,0,0,0,0,0,0],
                'Users'           => [0,0,0,0,0,0,0,0,0,0,0],
                'Audit Log'       => [0,0,0,0,0,0,0,0,0,0,0],
            ],
        ];

        $fields = ['can_read','can_create','can_update','can_delete','can_approve','can_reject','can_print','can_import','can_export','can_upload','can_edit_locked'];

        DB::table('role_menu_permissions')->truncate();

        foreach ($matrix as $role => $permissions) {
            foreach ($permissions as $menuName => $values) {
                $menu = $menus->get($menuName);
                if (!$menu) continue;

                $row = ['role' => $role, 'menu_id' => $menu->id, 'created_at' => now(), 'updated_at' => now()];
                foreach ($fields as $i => $field) {
                    $row[$field] = (bool)($values[$i] ?? false);
                }
                DB::table('role_menu_permissions')->insert($row);
            }
        }
    }
}
