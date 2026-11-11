<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserMenuPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const ALLOWED_ROLES = [
        'operasional', 'warehouse', 'DRM', 'DDM',
        'superadmin', 'developer', 'customer',
        'admin_accounting', 'direktur',
    ];

    public function index(Request $request)
    {
        $query = User::with('area');

        if ($request->has('role')) {
            $query->where('role', $request->role);
        }
        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('username', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        // Non-god users only see their level and below
        $me = $request->user();
        if (!$me->isGod()) {
            $query->whereNotIn('role', ['developer', 'superadmin']);
        }

        return response()->json($query->latest()->paginate(50));
    }

    public function myCustomers(Request $request)
    {
        $user = $request->user();
        $query = User::with(['areas', 'customerProfile.drm', 'customerProfile.brands'])->where('role', 'customer');

        if (!$user->isGod() && $user->role === 'DRM' && !$request->boolean('all')) {
            $query->whereHas('customerProfile', function($q) use ($user) {
                $q->where('drm_id', $user->id);
            });
        }

        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $data = $query->latest()->get()->map(function($u) {
            $u->approval_status = $u->customerProfile?->status ?? $u->approval_status;
            return $u;
        });

        return response()->json(['data' => $data]);
    }

    public function customerBatteries(Request $request, User $user)
    {
        $query = \App\Models\InventoryItem::with('product')
            ->where('buyer_id', $user->id);

        return response()->json(['data' => $query->latest()->get()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'email'    => 'nullable|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role'     => ['required', Rule::in(self::ALLOWED_ROLES)],
            'area_id'  => 'nullable|exists:areas,id',
            'area_ids' => 'nullable|array',
            'area_ids.*' => 'exists:areas,id',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $areaIds = $request->area_ids;
        unset($validated['area_ids']);

        // Auto-generate customer code for customer role
        if ($validated['role'] === 'customer') {
            $validated['customer_code'] = User::generateCustomerCode();
        }

        $user = User::create($validated);

        // Sync area pivot
        if ($areaIds) {
            $user->areas()->sync($areaIds);
        }

        // Copy role defaults from role_menu_permissions to user_menu_permissions
        $this->copyRolePermissions($user);

        \App\Models\AuditLog::record(
            'created', 'Users',
            "User baru dibuat: {$user->name} [Role: {$user->role}]",
            [], $user->toArray(), $user->id
        );

        return response()->json($user->load(['area', 'areas']), 201);
    }

    public function show(User $user)
    {
        return response()->json($user->load(['area', 'menuPermissions.menu']));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name'     => 'sometimes|string|max:255',
            'username' => ['sometimes', 'string', Rule::unique('users')->ignore($user->id)],
            'email'    => ['sometimes', 'nullable', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => 'sometimes|nullable|string|min:6',
            'role'     => ['sometimes', Rule::in(self::ALLOWED_ROLES)],
            'area_id'  => 'nullable|exists:areas,id',
            'area_ids' => 'nullable|array',
            'area_ids.*' => 'exists:areas,id',
            'is_active' => 'sometimes|boolean',
        ]);

        if (isset($validated['password']) && $validated['password']) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $areaIds = $request->area_ids;
        unset($validated['area_ids']);
        $user->update($validated);

        if ($request->has('area_ids')) {
            $user->areas()->sync($areaIds ?: []);
        }

        \App\Models\AuditLog::record(
            'updated', 'Users',
            "Update user: {$user->name}",
            [], $user->fresh()->toArray(), $user->id
        );

        return response()->json($user->load(['area', 'areas', 'menuPermissions.menu']));
    }

    public function destroy(User $user)
    {
        $userName = $user->name;
        $userId   = $user->id;
        $user->delete();

        \App\Models\AuditLog::record(
            'deleted', 'Users',
            "Hapus user: {$userName}", [], [], $userId
        );

        return response()->json(['message' => 'User berhasil dihapus.']);
    }

    public function toggleActive(Request $request, User $user)
    {
        $user->update(['is_active' => !$user->is_active]);

        \App\Models\AuditLog::record(
            'updated', 'Users',
            ($user->is_active ? 'Aktifkan' : 'Nonaktifkan') . " user: {$user->name}",
            [], ['is_active' => $user->is_active], $user->id
        );

        return response()->json([
            'message' => $user->is_active ? 'User diaktifkan.' : 'User dinonaktifkan.',
            'user'    => $user->load('area'),
        ]);
    }

    public function resetPassword(Request $request, User $user)
    {
        $request->validate(['new_password' => 'required|string|min:6']);
        $user->update(['password' => Hash::make($request->new_password)]);

        \App\Models\AuditLog::record(
            'updated', 'Users',
            "Reset password user: {$user->name}", [], [], $user->id
        );

        return response()->json(['message' => 'Password berhasil direset.']);
    }

    // ─── Permission Management ────────────────────────────────────────

    public function getPermissions(User $user)
    {
        $permissions = UserMenuPermission::with('menu')
            ->where('user_id', $user->id)->get();

        return response()->json(['permissions' => $permissions]);
    }

    public function syncPermissions(Request $request, User $user)
    {
        $request->validate([
            'permissions'              => 'required|array',
            'permissions.*.menu_id'    => 'required|exists:menus,id',
            'permissions.*.can_read'   => 'boolean',
            'permissions.*.can_create' => 'boolean',
            'permissions.*.can_update' => 'boolean',
            'permissions.*.can_delete' => 'boolean',
            'permissions.*.can_approve'     => 'boolean',
            'permissions.*.can_reject'      => 'boolean',
            'permissions.*.can_print'       => 'boolean',
            'permissions.*.can_import'      => 'boolean',
            'permissions.*.can_export'      => 'boolean',
            'permissions.*.can_upload'      => 'boolean',
            'permissions.*.can_edit_locked' => 'boolean',
        ]);

        UserMenuPermission::where('user_id', $user->id)->delete();

        $fields = ['can_read','can_create','can_update','can_delete','can_approve','can_reject','can_print','can_import','can_export','can_upload','can_edit_locked'];

        foreach ($request->permissions as $perm) {
            $hasAny = collect($fields)->contains(fn($f) => !empty($perm[$f]));
            if (!$hasAny) continue;

            $row = ['user_id' => $user->id, 'menu_id' => $perm['menu_id']];
            foreach ($fields as $f) {
                $row[$f] = $perm[$f] ?? false;
            }
            UserMenuPermission::create($row);
        }

        \App\Models\AuditLog::record(
            'updated', 'Users',
            "Sync permissions untuk: {$user->name}",
            [], ['permissions_count' => count($request->permissions)], $user->id
        );

        return response()->json(['message' => 'Permissions berhasil disimpan.']);
    }

    public function getRoleDefaults($role)
    {
        $this->ensurePermissionsAreSeeded();

        $defaults = \DB::table('role_menu_permissions')
            ->where('role', $role)
            ->get();

        return response()->json([
            'role' => $role,
            'permissions' => $defaults
        ]);
    }

    // ─── Private Helpers ─────────────────────────────────────────────

    private function ensurePermissionsAreSeeded(): void
    {
        $returnsMenu = \DB::table('menus')->where('name', 'Returns')->first();
        $needsSeeding = false;
        if ($returnsMenu) {
            $warehouseCanReadReturns = \DB::table('role_menu_permissions')
                ->where('role', 'warehouse')
                ->where('menu_id', $returnsMenu->id)
                ->where('can_read', true)
                ->exists();

            $operasionalCannotCreateReturns = \DB::table('role_menu_permissions')
                ->where('role', 'operasional')
                ->where('menu_id', $returnsMenu->id)
                ->where('can_create', false)
                ->exists();

            if ($warehouseCanReadReturns || $operasionalCannotCreateReturns) {
                $needsSeeding = true;
            }
        } else {
            $needsSeeding = true;
        }

        if ($needsSeeding || \DB::table('role_menu_permissions')->count() < 100) {
            $seeder = new \Database\Seeders\RolePermissionSeeder();
            $seeder->run();
        }
    }

    private function copyRolePermissions(User $user): void
    {
        $this->ensurePermissionsAreSeeded();

        $defaults = \DB::table('role_menu_permissions')
            ->where('role', $user->role)->get();

        foreach ($defaults as $d) {
            UserMenuPermission::create([
                'user_id'        => $user->id,
                'menu_id'        => $d->menu_id,
                'can_read'       => $d->can_read,
                'can_create'     => $d->can_create,
                'can_update'     => $d->can_update,
                'can_delete'     => $d->can_delete,
                'can_approve'    => $d->can_approve,
                'can_reject'     => $d->can_reject,
                'can_print'      => $d->can_print,
                'can_import'     => $d->can_import,
                'can_export'     => $d->can_export,
                'can_upload'     => $d->can_upload,
                'can_edit_locked'=> $d->can_edit_locked,
            ]);
        }
    }
}
