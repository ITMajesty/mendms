<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;
use App\Models\UserMenuPermission;
use App\Models\User;

class MarketAnalyticsMenuSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create the Menu entry
        $menu = Menu::updateOrCreate(
            ['route' => '/targets'],
            [
                'name'  => 'Market Targets',
                'icon'  => 'Target', // Lucide icon name
                'order' => 90,
            ]
        );

        // 2. Grant access to specific roles
        $roles = ['superadmin', 'direktur', 'DDM', 'DRM', 'admin_accounting', 'operasional'];
        $users = User::whereIn('role', $roles)->get();

        foreach ($users as $user) {
            $isDrm = $user->role === 'DRM';
            UserMenuPermission::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'menu_id' => $menu->id,
                ],
                [
                    'can_read'   => true,
                    'can_create' => !$isDrm,
                    'can_update' => !$isDrm,
                    'can_delete' => !$isDrm,
                ]
            );
        }
    }
}
