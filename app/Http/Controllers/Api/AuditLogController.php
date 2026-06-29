<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * GET /api/audit-logs
     * Daftar audit log dengan filter & pagination
     */
    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::with('user:id,name,role');

        if ($request->filled('sort')) {
            $dir = $request->input('dir', 'desc') === 'asc' ? 'asc' : 'desc';
            $sortColumn = in_array($request->sort, ['created_at', 'user_name', 'action', 'module', 'description', 'ip_address']) ? $request->sort : 'created_at';
            $query->orderBy($sortColumn, $dir);
        } else {
            $query->orderByDesc('created_at');
        }

        // Filter: module
        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        // Filter: action (created | updated | deleted)
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        // Filter: user_id
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter: date range
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        // Filter: search (nama user atau deskripsi)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'ilike', "%{$search}%")
                  ->orWhere('description', 'ilike', "%{$search}%")
                  ->orWhere('module', 'ilike', "%{$search}%");
            });
        }

        // Support ?limit=20 (from sidebar) or ?per_page=25 (from full audit page)
        $limit = (int) $request->input('limit', 0);
        if ($limit > 0) {
            $logs = $query->limit(min($limit, 100))->get();
            return response()->json(['data' => $logs, 'pagination' => null]);
        }

        $perPage = min((int) $request->input('per_page', 25), 100);
        $logs    = $query->paginate($perPage);

        return response()->json([
            'data'       => $logs->items(),
            'pagination' => [
                'current_page' => $logs->currentPage(),
                'last_page'    => $logs->lastPage(),
                'per_page'     => $logs->perPage(),
                'total'        => $logs->total(),
            ],
        ]);
    }

    /**
     * GET /api/audit-logs/{id}
     * Detail satu log (termasuk old_values & new_values lengkap)
     */
    public function show(int $id): JsonResponse
    {
        $log = AuditLog::with('user:id,name,role,email')->findOrFail($id);
        return response()->json($log);
    }

    /**
     * GET /api/audit-logs/summary
     * Statistik ringkas untuk card di halaman audit
     */
    public function summary(): JsonResponse
    {
        $byAction = AuditLog::selectRaw('action, COUNT(*) as total')
            ->groupBy('action')
            ->pluck('total', 'action');

        $byModule = AuditLog::selectRaw('module, COUNT(*) as total')
            ->groupBy('module')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $recentUsers = AuditLog::selectRaw('user_id, user_name, user_role, MAX(created_at) as last_activity, COUNT(*) as total_actions')
            ->groupBy('user_id', 'user_name', 'user_role')
            ->orderByDesc('last_activity')
            ->limit(5)
            ->get();

        return response()->json([
            'total_logs'   => AuditLog::count(),
            'by_action'    => $byAction,
            'by_module'    => $byModule,
            'recent_users' => $recentUsers,
        ]);
    }

    /**
     * GET /api/audit-logs/modules
     * Daftar modul unik untuk filter dropdown
     */
    public function modules(): JsonResponse
    {
        $modules = AuditLog::distinct()->orderBy('module')->pluck('module');
        return response()->json($modules);
    }
}
