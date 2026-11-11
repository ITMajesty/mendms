<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Menambahkan menu "Brands" (management brand dari sidebar)
     * + permission penuh untuk developer/superadmin/direktur.
     * Idempoten: aman dijalankan berulang.
     */
    public function up(): void
    {
        $now = now();

        $brandExists = DB::table('menus')->where('name', 'Brands')->exists();
        if (!$brandExists) {
            $data = [
                'name' => 'Brands',
                'icon' => 'Tags',
                'route' => '/brands',
                'order' => 15,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $maxId = DB::table('menus')->max('id');
            if ($maxId !== null) {
                // Non-empty menus: pastikan id unik (amankan dari sequence yang ketinggalan
                // sehingga Brands tidak menabrak id menu lain — mis. Dashboard).
                $newId = (int) $maxId + 1;
                $data['id'] = $newId;
                DB::table('menus')->insert($data);

                if (DB::connection()->getDriverName() === 'pgsql') {
                    DB::statement("SELECT setval(pg_get_serial_sequence('menus', 'id'), GREATEST((SELECT COALESCE(MAX(id), 0) FROM menus), ?))", [$newId]);
                }
            } else {
                // Table kosong (fresh DB): biarkan sequence yang menentukan id.
                DB::table('menus')->insert($data);
            }
        }

        $menuId = DB::table('menus')->where('name', 'Brands')->value('id');
        if (!$menuId) {
            return;
        }

        // Bersihkan baris legacy yang bukan target (menu_id bisa bergeser akibat reseed menus)
        DB::table('role_menu_permissions')
            ->where('menu_id', $menuId)
            ->whereNotIn('role', ['developer', 'superadmin', 'direktur'])
            ->delete();

        $fields = ['can_read','can_create','can_update','can_delete','can_approve','can_reject','can_print','can_import','can_export','can_upload','can_edit_locked'];

        foreach (['developer', 'superadmin', 'direktur'] as $role) {
            $values = array_fill_keys($fields, true);
            DB::table('role_menu_permissions')->updateOrInsert(
                ['role' => $role, 'menu_id' => $menuId],
                array_merge($values, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }

    public function down(): void
    {
        $menuIds = DB::table('menus')->where('name', 'Brands')->pluck('id');
        if ($menuIds->isNotEmpty()) {
            DB::table('role_menu_permissions')->whereIn('menu_id', $menuIds)->delete();
            DB::table('menus')->whereIn('id', $menuIds)->delete();
        }
    }
};