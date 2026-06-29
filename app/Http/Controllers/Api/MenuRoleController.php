<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\UserMenuPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuRoleController extends Controller
{
    /**
     * Get all menus (superadmin only) — for legacy role-based settings view
     */
    public function index()
    {
        $userRole = request()->user()->role;
        if (!in_array($userRole, ['superadmin', 'admin_accounting'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Use DB directly to bypass any potential hidden scopes or cache on the model
        $menus = DB::table('menus')
            ->where('name', 'not ilike', '%takedown%')
            ->orderBy('order')
            ->get();
        return response()->json(['menus' => $menus]);
    }

    /**
     * Get menus accessible by the current logged-in user
     * - superadmin: all menus, full CRUD
     * - developer: only Dev Console
     * - everyone else: from user_menu_permissions table
     */
    public function myMenus()
    {
        $user = request()->user();
        $userRole = $user->role;

        // Superadmin & Developer see everything with full permissions
        if ($userRole === 'superadmin' || $userRole === 'developer') {
            $menus = Menu::whereNotIn('name', ['Role Settings', 'Dev Console'])
                ->orderBy('order')->get()->map(function ($menu) {
                $menu->permissions = [
                    'can_create' => true,
                    'can_read'   => true,
                    'can_update' => true,
                    'can_delete' => true,
                ];
                return $menu;
            });

            // Hide Battery and Battery Takedown
            $menus = $menus->filter(function($m) {
                $name = strtolower($m->name);
                return !str_contains($name, 'takedown'); //&& $name != 'Battery'
            })->values();

            return response()->json($menus);
        }

        // Developer gets a single dedicated menu
        if ($userRole === 'developer') {
            return response()->json([
                (object)[
                    'id'          => 9999,
                    'name'        => 'Dev Console',
                    'icon'        => 'Monitor',
                    'route'       => '/dev-dashboard',
                    'order'       => 0,
                    'permissions' => [
                        'can_create' => true,
                        'can_read'   => true,
                        'can_update' => true,
                        'can_delete' => true,
                    ],
                ],
            ]);
        }

        // All other users: load from user_menu_permissions (per-user)
        $userPerms = UserMenuPermission::with('menu')
            ->where('user_id', $user->id)
            ->where('can_read', true)
            ->get();

        if ($userPerms->isEmpty()) {
            // Fallback to default role permissions if no user-specific record exists
            $rolePerms = DB::table('role_menu_permissions')
                ->where('role', $userRole)
                ->where('can_read', true)
                ->get();

            $menus = $rolePerms->map(function ($perm) {
                $menu = Menu::find($perm->menu_id);
                if (!$menu) return null;
                $menu->permissions = [
                    'can_create' => (bool) $perm->can_create,
                    'can_read'   => (bool) $perm->can_read,
                    'can_update' => (bool) $perm->can_update,
                    'can_delete' => (bool) $perm->can_delete,
                ];
                return $menu;
            })->filter()->sortBy('order')->values();
        } else {
            $menus = $userPerms->map(function ($perm) {
                $menu = $perm->menu;
                if (!$menu) return null;
                $menu->permissions = [
                    'can_create' => (bool) $perm->can_create,
                    'can_read'   => (bool) $perm->can_read,
                    'can_update' => (bool) $perm->can_update,
                    'can_delete' => (bool) $perm->can_delete,
                ];
                return $menu;
            })->filter()->sortBy('order')->values();
        }

        // Hide Battery and Battery Takedown
        $menus = $menus->filter(function($m) {
            $name = strtolower($m->name);
            return !str_contains($name, 'takedown'); //&& $name !== 'battery'
        })->values();

        return response()->json($menus);
    }
}
