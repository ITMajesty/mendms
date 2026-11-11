<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Claim;
use App\Models\SalesOrder;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\InventoryItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DevMonitorController extends Controller
{
    /**
     * Helper to ensure only developer role can perform destructive actions
     */
    private function validateDeveloper(Request $request)
    {
        if ($request->user()->role !== 'developer') {
            abort(403, 'Aksi ini hanya diizinkan untuk akun Developer Majesty.');
        }
    }

    /**
     * GET /api/dev/system-stats
     * Statistik menyeluruh seluruh sistem untuk monitoring developer
     */
    public function systemStats(): JsonResponse
    {
        // ─── User Stats ───────────────────────────────────────────────
        $usersByRole = User::selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $activeUsers = User::where('is_active', true)->count();
        $totalUsers  = User::count();

        // ─── Audit Log Stats ──────────────────────────────────────────
        $auditTotal    = AuditLog::count();
        $auditToday    = AuditLog::whereDate('created_at', today())->count();
        $auditThisWeek = AuditLog::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count();

        $auditByAction = AuditLog::selectRaw('action, COUNT(*) as total')
            ->groupBy('action')
            ->pluck('total', 'action');

        $auditByModule = AuditLog::selectRaw('module, COUNT(*) as total')
            ->groupBy('module')
            ->orderByDesc('total')
            ->limit(10)
            ->get(['module', 'total']);

        // ─── Daily counts untuk seluruh bulan ini (calendar heatmap) ──────
        $monthStart  = now()->startOfMonth();
        $daysInMonth = now()->daysInMonth;

        $rawMonth = AuditLog::selectRaw('CAST(created_at AS DATE) as date, COUNT(*) as total')
            ->where('created_at', '>=', $monthStart)
            ->where('created_at', '<=', now()->endOfDay())
            ->groupBy(DB::raw('CAST(created_at AS DATE)'))
            ->pluck('total', 'date')
            ->toArray();

        $auditTrend = collect(range(1, $daysInMonth))->map(function ($day) use ($rawMonth, $monthStart) {
            $date = $monthStart->copy()->addDays($day - 1)->format('Y-m-d');
            return ['date' => $date, 'total' => $rawMonth[$date] ?? 0];
        })->values();

        // Trend 7 hari untuk bar-chart di overview
        $rawTrend7 = AuditLog::selectRaw('CAST(created_at AS DATE) as date, COUNT(*) as total')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy(DB::raw('CAST(created_at AS DATE)'))
            ->pluck('total', 'date')
            ->toArray();
        $trend7days = collect(range(6, 0))->map(function ($daysAgo) use ($rawTrend7) {
            $date = now()->subDays($daysAgo)->format('Y-m-d');
            return ['date' => $date, 'total' => $rawTrend7[$date] ?? 0];
        })->values();

        // ─── Most Active Users (by audit log count) ───────────────────
        $mostActiveUsers = AuditLog::selectRaw('user_id, user_name, user_role, COUNT(*) as action_count, MAX(created_at) as last_seen')
            ->whereNotNull('user_id')
            ->groupBy('user_id', 'user_name', 'user_role')
            ->orderByDesc('action_count')
            ->limit(10)
            ->get();

        // ─── Data Counts ──────────────────────────────────────────────
        $dataCounts = [
            'claims'          => Claim::count(),
            'sales_orders'    => SalesOrder::count(),
            'stock_in'        => StockIn::count(),
            'stock_out'       => StockOut::count(),
            'inventory_items' => InventoryItem::count(),
        ];

        // ─── Breakdown status klaim ───────────────────────────────────
        $claimByStatus = Claim::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // ─── Recent 5 audit logs ──────────────────────────────────────
        $recentLogs = AuditLog::orderByDesc('created_at')
            ->limit(10)
            ->get(['id', 'user_name', 'user_role', 'action', 'module', 'description', 'ip_address', 'created_at']);

        return response()->json([
            'users' => [
                'total'        => $totalUsers,
                'active'       => $activeUsers,
                'inactive'     => $totalUsers - $activeUsers,
                'by_role'      => $usersByRole,
            ],
            'audit' => [
                'total'        => $auditTotal,
                'today'        => $auditToday,
                'this_week'    => $auditThisWeek,
                'by_action'    => $auditByAction,
                'by_module'    => $auditByModule,
                'trend_7days'  => $trend7days,
                'daily_counts' => $auditTrend,
                'recent'       => $recentLogs,
            ],
            'most_active_users' => $mostActiveUsers,
            'data_counts'       => $dataCounts,
            'claim_by_status'   => $claimByStatus,
            'generated_at'      => now()->toIso8601String(),
        ]);
    }

    /**
     * GET /api/dev/user-activity
     * Detail aktivitas semua user (audit log per user, filter-able)
     */
    public function userActivity(Request $request): JsonResponse
    {
        $query = AuditLog::selectRaw("
                user_id,
                user_name,
                user_role,
                COUNT(*) as total_actions,
                SUM(CASE WHEN action = 'created' THEN 1 ELSE 0 END) as created_count,
                SUM(CASE WHEN action = 'updated' THEN 1 ELSE 0 END) as updated_count,
                SUM(CASE WHEN action = 'deleted' THEN 1 ELSE 0 END) as deleted_count,
                MAX(created_at) as last_activity,
                MIN(created_at) as first_activity
            ")
            ->whereNotNull('user_id')
            ->groupBy('user_id', 'user_name', 'user_role')
            ->orderByDesc('total_actions');

        if ($request->filled('from')) {
            $query->where('created_at', '>=', $request->from . ' 00:00:00');
        }
        if ($request->filled('to')) {
            $query->where('created_at', '<=', $request->to . ' 23:59:59');
        }

        $users = $query->get();
        return response()->json($users);
    }

    /**
     * GET /api/dev/tables
     * List all manage-able tables and their counts
     */
    public function getTables(): JsonResponse
    {
        // 10 Main Categories as requested
        $tables = [
            ['name' => 'products', 'label' => 'Inventory', 'count' => DB::table('products')->count()],
            ['name' => 'stock_ins', 'label' => 'Stock In', 'count' => DB::table('stock_ins')->count()],
            ['name' => 'stock_outs', 'label' => 'Stock Out', 'count' => DB::table('stock_outs')->count()],
            ['name' => 'claims', 'label' => 'Claims', 'count' => DB::table('claims')->count()],
            ['name' => 'sales_orders', 'label' => 'Sales Orders', 'count' => DB::table('sales_orders')->count()],
            ['name' => 'delivery_orders', 'label' => 'DO', 'count' => DB::table('delivery_orders')->count()],
            ['name' => 'purchase_orders', 'label' => 'PO', 'count' => DB::table('purchase_orders')->count()],
            ['name' => 'customer_profiles', 'label' => 'Customers', 'count' => DB::table('customer_profiles')->count()],
            ['name' => 'scrap_settlements', 'label' => 'Scrap Management', 'count' => DB::table('scrap_settlements')->count()],
            ['name' => 'return_orders', 'label' => 'Returns', 'count' => DB::table('return_orders')->count()],
            ['name' => 'users', 'label' => 'Users', 'count' => DB::table('users')->count()],
            ['name' => 'areas', 'label' => 'Areas (Dropdown)', 'count' => DB::table('areas')->count()],
            ['name' => 'brands', 'label' => 'Brands (Distributor)', 'count' => DB::table('brands')->count()],
            ['name' => 'audit_logs', 'label' => 'Audit Logs', 'count' => DB::table('audit_logs')->count()],
        ];

        return response()->json($tables);
    }

    /**
     * GET /api/dev/tables/{table}
     * Get paginated raw data from a table
     */
    public function getTableData($table, Request $request): JsonResponse
    {
        $limit = $request->input('limit', 15);
        $sort  = $request->input('sort', 'id');
        $dir   = $request->input('dir', 'desc') === 'asc' ? 'asc' : 'desc';

        $query = DB::table($table);

        // Support filtering (for drill-down)
        foreach ($request->all() as $key => $value) {
            if (in_array($key, ['page', 'limit', 'search', 'sort', 'dir'])) continue;
            try {
                $query->where($key, $value);
            } catch (\Exception $e) { /* ignore invalid column */ }
        }

        $data = $query->orderBy($sort, $dir)->paginate($limit);
        return response()->json($data);
    }

    /**
     * POST /api/dev/tables/{table}
     * Create a new row in a table (Raw Data)
     */
    public function store($table, Request $request): JsonResponse
    {
        $this->validateDeveloper($request);
        
        $data = $request->except(['id', 'created_at', 'updated_at']);

        if ($table === 'brands') {
            $data['name'] = trim((string) ($data['name'] ?? ''));
            if ($data['name'] === '') {
                return response()->json(['message' => 'Nama brand wajib diisi.'], 422);
            }
            $data['slug'] = (string) ($data['slug'] ?? \Illuminate\Support\Str::slug($data['name']));
            if (empty($data['slug'])) $data['slug'] = \Illuminate\Support\Str::slug($data['name']);
            if (array_key_exists('is_active', $data)) {
                $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) ? true : false;
            }
        }

        $id = DB::table($table)->insertGetId($data);

        return response()->json(['message' => "Data baru berhasil ditambahkan ke tabel $table dengan ID: $id", 'id' => $id]);
    }

    /**
     * PUT /api/dev/tables/{table}/{id}
     * Update an existing row (Raw Data)
     */
    public function update($table, $id, Request $request): JsonResponse
    {
        $this->validateDeveloper($request);

        $data = $request->except(['id', 'created_at', 'updated_at']);

        if ($table === 'brands') {
            if (isset($data['name'])) {
                $data['name'] = trim((string) $data['name']);
                if ($data['name'] === '') {
                    return response()->json(['message' => 'Nama brand wajib diisi.'], 422);
                }
                if (empty($data['slug'])) {
                    $data['slug'] = \Illuminate\Support\Str::slug($data['name']);
                }
            }
            if ($request->has('slug')) {
                $data['slug'] = trim((string) $request->slug);
            }
            if (array_key_exists('is_active', $data)) {
                $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) ? true : false;
            }
        }

        DB::table($table)->where('id', $id)->update($data);

        return response()->json(['message' => "Data ID $id di tabel $table berhasil diperbarui."]);
    }

    /**
     * DELETE /api/dev/tables/{table}/{id}
     * Delete a single row
     */
    public function deleteRow($table, $id, Request $request): JsonResponse
    {
        $this->validateDeveloper($request);

        DB::transaction(function () use ($table, $id) {
            // Logic khusus untuk pembersihan data secara total (Cascade Manual)
            switch ($table) {
                case 'products':
                    // Hapus segalanya yang berhubungan dengan produk ini
                    DB::table('inventory_items')->where('product_id', $id)->delete();
                    DB::table('stock_ins')->where('product_id', $id)->delete();
                    DB::table('stock_outs')->where('product_id', $id)->delete();
                    DB::table('claims')->where('product_id', $id)->delete();
                    break;

                case 'stock_ins':
                    // Hapus semua unit baterai yang dibuat dari Stock In ini
                    DB::table('inventory_items')->where('stock_in_id', $id)->delete();
                    break;

                case 'stock_outs':
                    // Kembalikan status baterai menjadi AVAILABLE jika histori penjualannya dihapus
                    DB::table('inventory_items')->where('stock_out_id', $id)->update([
                        'status' => 'AVAILABLE',
                        'stock_out_id' => null,
                        'buyer_id' => null,
                        'sold_at' => null,
                        'warranty_start_date' => null,
                        'warranty_end_date' => null,
                    ]);
                    break;

                case 'inventory_items':
                    // Pastikan tidak merusak rantai penggantian (replacement chain)
                    DB::table('inventory_items')->where('replacement_for_item_id', $id)->update(['replacement_for_item_id' => null]);
                    DB::table('claims')->where('replacement_item_id', $id)->update(['replacement_item_id' => null]);
                    break;

                case 'sales_orders':
                    // Hapus Delivery Orders yang terkait dengan SO ini
                    DB::table('delivery_orders')->where('sales_order_id', $id)->delete();
                    break;

                case 'brands':
                    // Lepas relasi brand dari seluruh profil customer
                    DB::table('brand_customer_profile')->where('brand_id', $id)->delete();
                    break;
            }

            // Hapus data utama
            DB::table($table)->where('id', $id)->delete();
        });

        return response()->json(['message' => "Data ID $id dari tabel $table (dan relasinya) berhasil dihapus total."]);
    }

    /**
     * POST /api/dev/tables/{table}/truncate
     * Truncate/Reset a table (Warning: DANGEROUS)
     */
    public function truncateTable($table, Request $request): JsonResponse
    {
        $this->validateDeveloper($request);

        try {
            $driver = DB::connection()->getDriverName();

            if ($driver === 'pgsql') {
                // Gunakan DELETE biasa tapi matikan proteksi FK sementara 
                // agar HANYA tabel ini yang terhapus isinya
                DB::statement("SET session_replication_role = 'replica';");
                DB::table($table)->delete();
                DB::statement("SET session_replication_role = 'origin';");
            } else if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0;');
                DB::table($table)->delete();
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            } else {
                DB::table($table)->delete();
            }

            return response()->json(['message' => "Tabel $table berhasil dikosongkan (Hanya tabel ini)."]);
        } catch (\Exception $e) {
            return response()->json(['message' => "Gagal: " . $e->getMessage()], 500);
        }
    }
}
