<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'login'    => 'required|string',   // bisa username atau email
            'password' => 'required',
        ]);

        $loginValue = $request->login;

        // Coba cari berdasarkan email dulu, lalu username
        $user = filter_var($loginValue, FILTER_VALIDATE_EMAIL)
            ? User::where('email', $loginValue)->first()
            : User::where('username', $loginValue)->orWhere('email', $loginValue)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['Username/email atau password salah.'],
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'login' => ['Akun Anda telah dinonaktifkan.'],
            ]);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'user'  => $user->load(['area', 'customerProfile.drm']),
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout berhasil.']);
    }

    public function me(Request $request)
    {
        $user = $request->user()->load(['area', 'customerProfile.drm']);
        return response()->json([
            'user'  => $user,
            'menus' => $this->buildMenuPermissions($user),
        ]);
    }


    private function buildMenuPermissions($user): array
    {
        $allMenus = \App\Models\Menu::where('is_active', true)->orderBy('order')->get();
        $fields   = ['can_read','can_create','can_update','can_delete','can_approve','can_reject','can_print','can_import','can_export','can_upload','can_edit_locked'];

        // God roles: all permissions on all menus
        if ($user->isGod()) {
            return $allMenus->map(function ($menu) use ($fields) {
                $perms = array_fill_keys($fields, true);
                return ['id' => $menu->id, 'name' => $menu->name, 'icon' => $menu->icon, 'route' => $menu->route, 'order' => $menu->order, 'permissions' => $perms];
            })->values()->toArray();
        }

        // Load user overrides
        $userOverrides = \App\Models\UserMenuPermission::where('user_id', $user->id)
            ->get()->keyBy('menu_id');

        // Load role defaults
        $roleDefaults = \DB::table('role_menu_permissions')
            ->where('role', $user->role)
            ->get()->keyBy('menu_id');

        $result = [];
        foreach ($allMenus as $menu) {
            // User override takes priority over role default
            $perm = $userOverrides->get($menu->id) ?? $roleDefaults->get($menu->id);
            if (!$perm) continue;

            $perms = [];
            foreach ($fields as $f) {
                $perms[$f] = (bool)($perm->$f ?? false);
            }

            // Only include menus the user can at least read
            if (!$perms['can_read']) continue;

            $result[] = [
                'id'          => $menu->id,
                'name'        => $menu->name,
                'icon'        => $menu->icon,
                'route'       => $menu->route,
                'order'       => $menu->order,
                'permissions' => $perms,
            ];
        }
        return $result;
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'     => 'sometimes|string|max:255',
            'password' => 'sometimes|string|min:8',
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user'    => $user->fresh()->load('area'),
        ]);
    }
}
