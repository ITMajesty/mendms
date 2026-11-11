<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class EnsureRole
{
    public function handle(Request $request, Closure $next, ...$roles): mixed
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthorized. No user.'], 403);
        }

        // Determine target menu based on API segment
        $path = $request->path();
        $cleanPath = str_replace('api/', '', $path);
        $segments = explode('/', $cleanPath);
        $segment = $segments[0] ?? '';

        // 1. Superadmin & Developer bypass all role restrictions
        if (in_array($user->role, ['superadmin', 'developer', 'direktur'])) {
            return $next($request);
        }

        // Warehouse, Operasional, Accounting, Direktur, and DRM get bypass for their core operational modules
        if (in_array($user->role, ['warehouse', 'operasional', 'admin_accounting', 'direktur', 'drm']) &&
            in_array($segment, ['inventory', 'delivery-orders', 'stock-outs', 'claims', 'products', 'sales-orders'])) {
            return $next($request);
        }

        // Customer gets bypass for their self-serve portal modules (including creating returns for their own batteries)
        if (strtolower($user->role) === 'customer' && in_array($segment, ['scrap', 'claims', 'inventory', 'sales-orders', 'delivery-orders', 'returns', 'dashboard'])) {
            return $next($request);
        }

        // DRM gets bypass for returns (they create returns on behalf of their customers)
        if (strtolower($user->role) === 'drm' && $segment === 'returns') {
            return $next($request);
        }

        // Mapping API segments to Menu routes (as defined in database/seeders)
        $mapping = [
            'stock-ins'       => '/stock-in',
            'stock-outs'      => '/stock-out',
            'purchase-orders' => '/purchase-orders/generator',
            'sales-orders'    => '/sales-orders',
            'delivery-orders' => '/delivery-orders',
            'claims'          => '/claims',
            'inventory'       => '/inventory',
            'products'        => '/battery',
            'customers'       => '/customers',
            'analytics'       => '/analytics',
            'dashboard'       => '/dashboard',
            'scrap'           => '/scrap-management',
            'returns'         => '/returns',
            'users'           => '/users',
            'audit-logs'      => '/audit-logs',
            'market'          => '/targets',
            'targets'         => '/targets',
        ];

        $targetRoute = $mapping[$segment] ?? '/' . $segment;

        // Find menu
        $menu = \App\Models\Menu::where('route', $targetRoute)
            ->orWhere('route', ltrim($targetRoute, '/'))
            ->first();

        // 3. If a menu exists for this route, check granular permissions
        if ($menu) {
            // 1. Check for individual user permissions (Priority)
            $permission = \App\Models\UserMenuPermission::where('user_id', $user->id)
                ->where('menu_id', $menu->id)
                ->first();

            // 2. Fallback to default role permissions if no user-specific record exists
            if (!$permission) {
                $permission = DB::table('role_menu_permissions')
                    ->where('role', $user->role)
                    ->where('menu_id', $menu->id)
                    ->first();
            }

            if ($permission) {
                $isAllowed = false;
                $method = $request->method();

                if ($method === 'GET' && $permission->can_read) {
                    $isAllowed = true;
                } elseif ($method === 'POST') {
                    // Default logic: must have can_create
                    if ($permission->can_create) {
                        $isAllowed = true;
                    }
                    // Special case for customers: DDM/DRM have specific rules, but fallback to can_create
                    if ($segment === 'customers') {
                        if ($user->role === 'DDM' && $permission->can_create) $isAllowed = true;
                        if ($user->role === 'DRM' && ($permission->can_create || $permission->can_update)) $isAllowed = true;
                    }
                } elseif (in_array($method, ['PUT', 'PATCH'])) {
                    // Allow if has update permission
                    if ($permission->can_update) {
                        $isAllowed = true;
                    }
                    // OR allow if it's an approval/rejection route and they have those permissions
                    elseif ($permission->can_approve && str_contains($path, 'approve')) {
                        $isAllowed = true;
                    } elseif ($permission->can_reject && str_contains($path, 'reject')) {
                        $isAllowed = true;
                    }

                    // Special restriction: DDM cannot update customers EXCEPT for approval/target actions
                    if ($segment === 'customers' && $user->role === 'DDM' && $isAllowed) {
                        if (!str_contains($path, 'approve') && !str_contains($path, 'target')) {
                            $isAllowed = false;
                        }
                    }
                } elseif ($method === 'DELETE' && $permission->can_delete) {
                    $isAllowed = true;
                }

                if ($isAllowed) {
                    return $next($request);
                }
            }
        }

        // 4. Special Case for Customers Module
        if ($segment === 'customers') {
            // DDM can create (POST) but NOT update (PUT/PATCH) except for approval
            if ($user->role === 'DDM') {
                if ($request->method() === 'POST' || $request->method() === 'GET') {
                    return $next($request);
                }
                if (in_array($request->method(), ['PUT', 'PATCH']) && (str_contains($path, 'approve') || str_contains($path, 'target'))) {
                    return $next($request);
                }
            }
            // DRM can create & update (for Perubahan Data flow)
            if ($user->role === 'DRM') {
                return $next($request);
            }
        }

        // DDM still gets access to Users (to create customers as users)
        if ($user->role === 'DDM' && $segment === 'users') {
            return $next($request);
        }

        // 5. Fallback: Check if the role is explicitly allowed in the middleware definition (api.php)
        if (count($roles) > 0 && in_array($user->role, $roles)) {
            return $next($request);
        }

        return response()->json([
            'message' => 'Unauthorized. Insufficient permission for ' . ($menu ? $menu->name : $segment),
            'debug' => [
                'role' => $user->role,
                'method' => $request->method(),
                'target' => $targetRoute,
                'menu' => $menu ? $menu->name : 'Not Found',
                'permissions_found' => $permission ? true : false,
                'user_id' => $user->id
            ]
        ], 403);
    }
}
