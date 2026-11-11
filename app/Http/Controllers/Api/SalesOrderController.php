<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Http\Request;

class SalesOrderController extends Controller
{
    public function index(Request $request)
    {
        // Self-healing database check: repair any completed Sales Orders that were returned
        try {
            $returns = \App\Models\ReturnOrder::all();

            foreach ($returns as $ret) {
                $reason = $ret->reason ?? '';

                // 1. Check for whole SO returns
                if (preg_match('/\[RETURN SO:\s*(SO-[\w-]+)\]/i', $reason, $matches) ||
                    preg_match('/\[RETUR SO:\s*(SO-[\w-]+)\]/i', $reason, $matches)) {
                    $soNumber = $matches[1];

                    $soItems = SalesOrder::where('so_number', $soNumber)->get();
                    foreach ($soItems as $soItem) {
                        /** @var \App\Models\SalesOrder $soItem */
                        if (in_array(strtoupper($soItem->status), ['COMPLETED', 'APPROVED', 'PENDING'])) {
                            $soItem->update([
                                'status' => 'RETURN',
                                'notes' => trim(($soItem->notes ? $soItem->notes . "\n" : "") . " [Returned whole SO with Return Order: {$ret->return_number}]")
                            ]);
                        }
                    }
                }

                // 2. Check for specific SN / DO returns
                if (preg_match('/SN:\s*([^\s|\]]+)/i', $reason, $snMatches) &&
                    preg_match('/DO:\s*([^\s|]+)/i', $reason, $doMatches)) {

                    $sn = $snMatches[1];
                    $doNumber = $doMatches[1];

                    $do = \DB::table('delivery_orders')->where('do_number', $doNumber)->first();
                    if (!$do && strpos($doNumber, '-') !== false) {
                        $parts = explode('-', $doNumber);
                        if (count($parts) >= 3) {
                            $do = \DB::table('delivery_orders')
                                ->where('do_number', 'like', $parts[0] . '-' . $parts[1] . '-' . $parts[2] . '%')
                                ->first();
                        }
                    }

                    if ($do) {
                        $so = SalesOrder::find($do->sales_order_id);
                        if ($so && in_array(strtoupper($so->status), ['COMPLETED', 'APPROVED', 'PENDING'])) {
                            $so->update([
                                'status' => 'RETURN',
                                'notes' => trim(($so->notes ? $so->notes . "\n" : "") . " [Baterai SN: {$sn} di-return dengan nomor return {$ret->return_number}]")
                            ]);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            \Log::error("Failed to repair SO return statuses: " . $e->getMessage());
        }

        $query = SalesOrder::with(['product', 'requester', 'approver', 'customer']);
        $user = $request->user();

        if (strtolower($user->role) === 'customer') {
            $query->where(function($q) use ($user) {
                $q->where('customer_id', $user->id)
                  ->orWhere('requester_id', $user->id);
            });
        } elseif (strtolower($user->role) === 'drm') {
            $query->where(function($q) use ($user) {
                $q->where('requester_id', $user->id)
                  ->orWhereHas('customer.customerProfile', function($cq) use ($user) {
                      $cq->where('drm_id', $user->id);
                  });
            });
        } elseif ($user->role === 'DDM') {
            // DDM sees all
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);

            // If listing COMPLETED sales orders, automatically exclude any SOs that have already been returned
            if ($request->status === 'COMPLETED') {
                $returnedSoNumbers = [];
                $returns = \App\Models\ReturnOrder::where(function($q) {
                        $q->where('reason', 'like', '%[RETURN SO:%')
                          ->orWhere('reason', 'like', '%[RETUR SO:%');
                    })
                    ->pluck('reason');

                foreach ($returns as $reason) {
                    if (preg_match('/\[RETURN SO:\s*(SO-[\w-]+)\]/i', $reason, $matches) ||
                        preg_match('/\[RETUR SO:\s*(SO-[\w-]+)\]/i', $reason, $matches)) {
                        $returnedSoNumbers[] = $matches[1];
                    }
                }

                if (count($returnedSoNumbers) > 0) {
                    $query->whereNotIn('so_number', $returnedSoNumbers);
                }
            }
        }

        if ($request->has('customer_id') && $request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->has('month') && $request->month) {
            $query->whereMonth('created_at', $request->month);
        }

        if ($request->has('year') && $request->year) {
            $query->whereYear('created_at', $request->year);
        }

        $salesOrders = $query->latest()->get();
        foreach ($salesOrders as $so) {
            $this->computeDynamicQuantities($so);

            $so->completed_qty = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('sales_order_id', $so->id)
            ->where('status', 'DELIVERED')
            ->sum('qty_ready');

            $so->waiting_approval_qty = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('sales_order_id', $so->id)
            ->where('status', 'WAITING_APPROVAL')
            ->sum('qty_ready');

            $so->bo_hold_qty = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('sales_order_id', $so->id)
            ->where('status', 'HOLD')
            ->sum('qty_hold');

        }


        return response()->json($salesOrders);
    }

    /**
     * GET /sales-orders/completed-stats
     * Completed KPI based on when the DO was actually delivered (realtime),
     * not when the SO was created. Falls back to updated_at for legacy rows
     * without delivery_date. Deliveries of cancelled SOs still count.
     */
    public function completedStats(Request $request)
    {
        $dateCol = 'COALESCE(delivery_date, DATE(updated_at))';

        $query = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('status', 'DELIVERED');

        if ($request->filled('date')) {
            $query->whereRaw("$dateCol = ?", [$request->input('date')]);
        } else {
            if ($request->filled('month')) {
                $query->whereRaw("EXTRACT(MONTH FROM $dateCol) = ?", [(int) $request->input('month')]);
            }
            if ($request->filled('year')) {
                $query->whereRaw("EXTRACT(YEAR FROM $dateCol) = ?", [(int) $request->input('year')]);
            }
        }

        return response()->json([
            'completed_qty' => (int) $query->sum('qty_ready'),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->has('items')) {
            $request->validate([
                'type' => 'required|in:formal,per_distribusi,freelance',
                'notes' => 'nullable|string',
                'items' => 'required|array',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.qty' => 'required|integer|min:1',
                'items.*.is_scrap' => 'boolean',
                'items.*.override_scrap_price' => 'nullable|numeric',
                'so_date' => 'nullable|date'
            ]);

            $type = $request->input('type');
            $status = ($type === 'formal') ? 'APPROVED' : 'PENDING';
            $soNumber = SalesOrder::generateSONumber($request->input('so_date'));
            $createdSos = [];

            // If sales role, allow passing requester_id (behalf of customer)
            $requesterId = $request->input('requester_id', $request->user()->id);
            // Allow management roles to create on behalf of customers
            $canCreateForOthers = in_array($request->user()->role, ['superadmin', 'developer', 'admin_accounting', 'direktur', 'DRM', 'DDM']);
            if (!$canCreateForOthers && $requesterId != $request->user()->id) {
                $requesterId = $request->user()->id; // Force self for regular customers
            }

            // Check Brand Permission for the target customer
            $targetUser = User::find($requesterId);
            $targetProfile = $targetUser?->customerProfile;
            if ($targetUser?->role === 'customer' && $targetProfile) {
                $allowedBrands = $targetProfile->brands()->pluck('brands.name')->all();

                foreach ($request->items as $item) {
                    $product = \App\Models\Product::find($item['product_id']);
                    if ($product && $product->brand && !in_array(strtolower($product->brand), array_map('strtolower', $allowedBrands))) {
                        return response()->json(['message' => "Customer tidak memiliki akses untuk brand {$product->brand}."], 403);
                    }
                }
            }

            // Block orders for discontinued products
            $discontinued = \App\Models\Product::whereIn('id', collect($request->items)->pluck('product_id')->unique())
                ->where('status', \App\Models\Product::STATUS_DISCONTINUED)
                ->pluck('name');
            if ($discontinued->isNotEmpty()) {
                return response()->json([
                    'message' => 'Tipe baterai sudah didiscontinue dan tidak dapat dipesan: ' . $discontinued->implode(', ') . '.'
                ], 422);
            }

            \Illuminate\Support\Facades\DB::transaction(function() use ($request, $type, $status, $soNumber, $requesterId, &$createdSos) {
                foreach ($request->items as $item) {
                    $soData = [
                        'so_number' => $soNumber,
                        'customer_id' => $requesterId, // The target customer
                        'product_id' => $item['product_id'],
                        'qty' => $item['qty'],
                        'requester_id' => $request->user()->id, // The person who created it
                        'status' => $status,
                        'notes' => $request->notes,
                        'type' => $type,
                        'is_scrap' => $item['is_scrap'] ?? false,
                        'override_scrap_price' => $item['override_scrap_price'] ?? null
                    ];
                    $so = new SalesOrder($soData);
                    if ($request->has('so_date') && $request->so_date) {
                        $so->timestamps = false;
                        $so->created_at = $request->so_date . ' ' . now()->format('H:i:s');
                        $so->updated_at = $so->created_at;
                    }
                    $so->save();

                    // ALWAYS calculate DOs and Reserve Stock upon creation (Booking Otomatis)
                    $this->processDeliveryOrder($so);

                    $createdSos[] = $so;
                }

                // Record Audit Log
                \App\Models\AuditLog::record(
                    'created',
                    'Sales Orders',
                    "Membuat Sales Order #{$soNumber} (" . count($createdSos) . " item)",
                    [],
                    ['so_number' => $soNumber, 'items_count' => count($createdSos)],
                    0
                );
            });

            foreach ($createdSos as $so) {
                $this->computeDynamicQuantities($so);
            }

            return response()->json($createdSos, 201);
        }

        // Backward compatibility
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty' => 'required|integer|min:1',
            'notes' => 'nullable|string',
            'type' => 'required|in:formal,per_distribusi,freelance',
            'is_scrap' => 'boolean',
            'override_scrap_price' => 'nullable|numeric',
            'so_date' => 'nullable|date'
        ]);

        $type = $request->input('type');
        $isScrap = $request->input('is_scrap', false);
        $status = ($type === 'formal') ? 'APPROVED' : 'PENDING';

        $targetCustomerId = $request->input('requester_id', $request->user()->id);
        $canCreateForOthers = in_array($request->user()->role, ['superadmin', 'developer', 'admin_accounting', 'direktur', 'DRM', 'DDM']);
        if (!$canCreateForOthers && $targetCustomerId != $request->user()->id) {
            $targetCustomerId = $request->user()->id;
        }

        // Block orders for discontinued products
        $legacyProduct = \App\Models\Product::find($request->product_id);
        if ($legacyProduct && $legacyProduct->status === \App\Models\Product::STATUS_DISCONTINUED) {
            return response()->json([
                'message' => "Tipe baterai {$legacyProduct->name} sudah didiscontinue dan tidak dapat dipesan."
            ], 422);
        }

        $soData = [
            'so_number' => SalesOrder::generateSONumber($request->input('so_date')),
            'customer_id' => $targetCustomerId,
            'product_id' => $request->product_id,
            'qty' => $request->qty,
            'requester_id' => $request->user()->id,
            'status' => $status,
            'notes' => $request->notes,
            'type' => $type,
            'is_scrap' => $isScrap,
            'override_scrap_price' => $request->override_scrap_price
        ];
        $so = new SalesOrder($soData);
        if ($request->has('so_date') && $request->so_date) {
            $so->timestamps = false;
            $so->created_at = $request->so_date . ' ' . now()->format('H:i:s');
            $so->updated_at = $so->created_at;
        }
        $so->save();

        // ALWAYS calculate DOs and Reserve Stock upon creation (Booking Otomatis)
        $this->processDeliveryOrder($so);

        // Record Audit Log
        \App\Models\AuditLog::record(
            'created',
            'Sales Orders',
            "Membuat Sales Order #{$so->so_number} untuk {$so->product?->name} (Customer: {$so->requester?->name})",
            [],
            $so->toArray(),
            $so->id
        );

        $this->computeDynamicQuantities($so);
        return response()->json($so->load(['product', 'requester']), 201);
    }

    /**
     * Endpoint for Sales Area/Manager to manually approve PENDING SOs
     * (E.g. Scrap per_distribusi or Freelance)
     */
    public function approve(Request $request, SalesOrder $salesOrder) {
        if ($salesOrder->status !== 'PENDING') {
            return response()->json(['message' => 'Hanya SO Pending yang bisa di-approve.'], 400);
        }

        $salesOrder->update([
            'status' => 'APPROVED',
            'approved_by' => $request->user()->id
        ]);

        $this->processDeliveryOrder($salesOrder);

        // Record Audit Log
        \App\Models\AuditLog::record(
            'updated',
            'Sales Orders',
            "Menyetujui Sales Order #{$salesOrder->so_number}",
            ['status' => 'PENDING'],
            ['status' => 'APPROVED'],
            $salesOrder->id
        );

        $so = $salesOrder->fresh();
        $this->computeDynamicQuantities($so);
        return response()->json($so);
    }

    /**
     * Accounting/Direktur approves or rejects the scrap pricing on a SO.
     * PUT /sales-orders/{id}/scrap-review
     */
    public function scrapReview(Request $request, SalesOrder $salesOrder)
    {
        $request->validate([
            'action'        => 'required|in:approve,reject',
            'reject_reason' => 'required_if:action,reject|nullable|string',
        ]);

        if (!$salesOrder->is_scrap) {
            return response()->json(['message' => 'SO ini bukan tipe scrap.'], 422);
        }

        if ($request->action === 'approve') {
            $salesOrder->update([
                'scrap_approved'    => true,
                'scrap_approved_by' => $request->user()->id,
                'scrap_approved_at' => now(),
                'scrap_reject_reason' => null,
            // Auto-approve the SO itself after scrap pricing approved
            'status'            => 'APPROVED',
            'approved_by'       => $request->user()->id,
        ]);
        $this->processDeliveryOrder($salesOrder);
        } else {
            $salesOrder->update([
                'scrap_approved'      => false,
                'scrap_approved_by'   => $request->user()->id,
                'scrap_approved_at'   => now(),
                'scrap_reject_reason' => $request->reject_reason,
                'status'              => 'CANCELLED',
            ]);
        }

        // Record Audit Log
        \App\Models\AuditLog::record(
            'updated',
            'Sales Orders',
            "Review scrap untuk SO #{$salesOrder->so_number}: " . strtoupper($request->action),
            [],
            ['action' => $request->action, 'status' => $salesOrder->status],
            $salesOrder->id
        );

        $so = $salesOrder->fresh()->load(['product', 'requester']);
        $this->computeDynamicQuantities($so);
        return response()->json($so);
    }

    public function processDeliveryOrder(SalesOrder $so)
    {
        // Calculate available stock for this product
        $availableStock = \App\Models\InventoryItem::where('product_id', $so->product_id)
                            ->where('status', 'AVAILABLE')
                            ->count();

        $qtyRequested = $so->qty;

        // Derive DO number from SO number:
        //   SO-YYYYMMDD-XXXX  → DO-YYYYMMDD-XXXX  (regular)
        //   CLM-YYYYMMDD-XXXX → CLM-YYYYMMDD-XXXX (claim replacement — keep prefix)
        $doBaseNumber = str_starts_with($so->so_number, 'CLM-')
            ? $so->so_number
            : 'DO-' . substr($so->so_number, 3);

        $getNextBoNumber = function () use ($doBaseNumber) {
            $existing = \Illuminate\Support\Facades\DB::table('delivery_orders')
                ->where('do_number', 'like', $doBaseNumber . '-BO%')
                ->orderByDesc('do_number')
                ->pluck('do_number');
            if ($existing->isEmpty()) {
                return $doBaseNumber . '-BO';
            }
            $max = 0;
            foreach ($existing as $num) {
                if (preg_match('/-BO-(\d+)$/', $num, $m)) {
                    $max = max($max, (int)$m[1]);
                } elseif (preg_match('/-BO$/', $num)) {
                    $max = max($max, 1);
                }
            }
            return $doBaseNumber . '-BO-' . ($max + 1);
        };

        // Guard: skip jika DO untuk SO ini sudah ada
        $alreadyExists = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('sales_order_id', $so->id)
            ->exists();
        if ($alreadyExists) {
            return response()->json(['message' => 'DO already exists for this SO'], 409);
        }

        // NEW LOGIC: All DOs start as WAITING_APPROVAL for operational review
        if ($availableStock >= $qtyRequested) {
            // Full fulfillment DO — same number as SO
            $doId = \Illuminate\Support\Facades\DB::table('delivery_orders')->insertGetId([
                'do_number' => $doBaseNumber,
                'sales_order_id' => $so->id,
                'customer_id' => $so->customer_id,
                'qty_ready' => $qtyRequested,
                'qty_hold' => 0,
                'status' => 'WAITING_APPROVAL', // Initially pending operational review
                'created_at' => $so->created_at ?: now(),
                'updated_at' => $so->created_at ?: now(),
            ]);

            // RESERVE STOCK (Postgres Compatible)
            $itemIds = \App\Models\InventoryItem::where('product_id', $so->product_id)
                ->where('status', 'AVAILABLE')
                ->orderBy('id')
                ->limit($qtyRequested)
                ->pluck('id');

            \App\Models\InventoryItem::whereIn('id', $itemIds)->update([
                'status' => 'RESERVED',
                'reserved_for_do_id' => $doId
            ]);

            $so->update(['fulfilled_qty' => $qtyRequested]);
        } else {
            // Partial / Stock Empty Split DO
            $qtyReady = $availableStock;
            $qtyHold = $qtyRequested - $availableStock;

            if ($qtyReady > 0) {
                // DO for available stock — same number as SO
                $doId = \Illuminate\Support\Facades\DB::table('delivery_orders')->insertGetId([
                    'do_number' => $doBaseNumber,
                    'sales_order_id' => $so->id,
                    'customer_id' => $so->customer_id,
                    'qty_ready' => $qtyReady,
                    'qty_hold' => 0,
                    'status' => 'WAITING_APPROVAL', // Initially pending
                    'created_at' => $so->created_at ?: now(),
                    'updated_at' => $so->created_at ?: now(),
                ]);

                // RESERVE STOCK (Postgres Compatible)
                $itemIds = \App\Models\InventoryItem::where('product_id', $so->product_id)
                    ->where('status', 'AVAILABLE')
                    ->orderBy('id')
                    ->limit($qtyReady)
                    ->pluck('id');

                \App\Models\InventoryItem::whereIn('id', $itemIds)->update([
                    'status' => 'RESERVED',
                    'reserved_for_do_id' => $doId
                ]);
            }

            if ($qtyHold > 0) {
                // DO for backordered stock — BO01 suffix
                \Illuminate\Support\Facades\DB::table('delivery_orders')->insert([
                    'do_number' => $getNextBoNumber(),
                    'sales_order_id' => $so->id,
                    'customer_id' => $so->customer_id,
                    'qty_ready' => 0,
                    'qty_hold' => $qtyHold,
                    'status' => 'HOLD', // Backorders stay in Menunggu Stok until stock arrives
                    'created_at' => $so->created_at ?: now(),
                    'updated_at' => $so->created_at ?: now(),
                ]);
            }

            $so->update([
                'fulfilled_qty' => $qtyReady,
                'hold_qty' => $qtyHold
            ]);
        }
    }

    public function updateStatus(Request $request, SalesOrder $salesOrder)
    {
        $user = $request->user();
        if (!in_array(strtolower($user->role), ['superadmin', 'developer', 'operasional', 'drm'])) {
            return response()->json(['message' => 'Anda tidak memiliki wewenang untuk memperbarui status Sales Order.'], 403);
        }

        // For backwards compatibility, if they cancel the SO it should cancel DOs
        if ($request->status === 'CANCELLED') {
            $doIds = \Illuminate\Support\Facades\DB::table('delivery_orders')
                ->where('sales_order_id', $salesOrder->id)
                ->where('status', '!=', 'DELIVERED')
                ->pluck('id');

            $hasDelivered = \Illuminate\Support\Facades\DB::table('delivery_orders')
                ->where('sales_order_id', $salesOrder->id)
                ->where('status', 'DELIVERED')
                ->exists();

            if ($hasDelivered && $doIds->isEmpty()) {
                return response()->json(['message' => 'Sales Order ini sudah dikirim seluruhnya dan tidak dapat dibatalkan.'], 422);
            }

            \Illuminate\Support\Facades\DB::transaction(function() use ($salesOrder, $doIds) {
                $salesOrder->update(['status' => 'CANCELLED']);

                \Illuminate\Support\Facades\DB::table('delivery_orders')
                    ->whereIn('id', $doIds)
                    ->update(['status' => 'CANCELLED', 'updated_at' => now()]);

                \Illuminate\Support\Facades\DB::table('inventory_items')
                    ->whereIn('reserved_for_do_id', $doIds)
                    ->where('status', 'RESERVED')
                    ->update([
                        'status' => 'AVAILABLE',
                        'reserved_for_do_id' => null,
                        'updated_at' => now(),
                    ]);

                self::syncStatus($salesOrder->id);
            });

            $stockInCtrl = new \App\Http\Controllers\Api\StockInController();
            $stockInCtrl->autoAllocateHoldDOs($salesOrder->product_id);

            // Record Audit Log
            \App\Models\AuditLog::record(
                'updated',
                'Sales Orders',
                "Membatalkan Sales Order #{$salesOrder->so_number} dan melepas stok reservasi.",
                [],
                ['status' => 'CANCELLED'],
                $salesOrder->id
            );
        }

        // Allow manual sync of status
        if ($request->status === 'SYNC') {
            self::syncStatus($salesOrder->id);
        }

        $so = $salesOrder->fresh()->load(['product', 'requester', 'approver']);
        $this->computeDynamicQuantities($so);
        return response()->json($so);
    }

    /**
     * Force-sync a single SO's status and quantities from actual DO data.
     * Used to fix stale data after DO deletions. Superadmin/Developer only.
     */
    public function forceSyncStatus(Request $request, $id)
    {
        $user = $request->user();
        if (!in_array(strtolower($user->role), ['superadmin', 'developer'])) {
            return response()->json(['message' => 'Hanya Superadmin dan Developer yang bisa melakukan sync status SO.'], 403);
        }

        $so = SalesOrder::find($id);
        if (!$so) {
            return response()->json(['message' => 'Sales Order tidak ditemukan.'], 404);
        }

        $before = [
            'status'        => $so->status,
            'fulfilled_qty' => $so->fulfilled_qty,
            'hold_qty'      => $so->hold_qty,
        ];

        // Raw DO data for debugging
        $rawDOs = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('sales_order_id', $id)
            ->select('id', 'do_number', 'sales_order_id', 'status', 'qty_ready', 'qty_hold')
            ->orderBy('id')
            ->get();

        self::syncStatus($id);

        $so->refresh();

        // Write DB state to log file
        try {
            $logData = [
                'timestamp' => date('Y-m-d H:i:s'),
                'so_id' => $id,
                'so_number' => $so->so_number,
                'so_details' => [
                    'qty' => $so->qty,
                    'fulfilled_qty' => $so->fulfilled_qty,
                    'hold_qty' => $so->hold_qty,
                    'status' => $so->status,
                ],
                'raw_dos_for_this_so' => $rawDOs->toArray(),
                'all_dos_for_same_so_number' => \Illuminate\Support\Facades\DB::table('delivery_orders')
                    ->where('do_number', 'LIKE', '%' . $so->so_number . '%')
                    ->get()
                    ->toArray()
            ];
            file_put_contents(base_path('so_debug.txt'), json_encode($logData, JSON_PRETTY_PRINT));
        } catch (\Exception $e) {
            file_put_contents(base_path('so_debug.txt'), 'Error logging in forceSyncStatus: ' . $e->getMessage());
        }

        \App\Models\AuditLog::record(
            'updated',
            'Sales Orders',
            "Force-sync status SO #{$so->so_number}: {$before['status']} → {$so->status}, ready: {$before['fulfilled_qty']} → {$so->fulfilled_qty}, hold: {$before['hold_qty']} → {$so->hold_qty}.",
            $before,
            ['status' => $so->status, 'fulfilled_qty' => $so->fulfilled_qty, 'hold_qty' => $so->hold_qty],
            $id
        );

        return response()->json([
            'message'  => "SO #{$so->so_number} berhasil disinkronkan ulang.",
            'so_id'    => $id,
            'before'   => $before,
            'after'    => [
                'status'        => $so->status,
                'fulfilled_qty' => $so->fulfilled_qty,
                'hold_qty'      => $so->hold_qty,
            ],
            'delivery_orders_in_db' => $rawDOs,
        ]);
    }


    /**

     * Re-calculate Sales Order status based on Delivery Orders reality.
     * Use this whenever a DO is updated to DELIVERED or CANCELLED.
     */
    public static function syncStatus($soId)
    {
        $so = SalesOrder::find($soId);
        if (!$so) return;

        if (in_array($so->status, ['PENDING', 'RETURN'])) return; // Do not auto-change PENDING/RETURN SO

        $totalDOs = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('sales_order_id', $soId)
            ->count();

        $cancelledDOs = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('sales_order_id', $soId)
            ->where('status', 'CANCELLED')
            ->count();

        $activeDOs = $totalDOs - $cancelledDOs; // DOs that are NOT cancelled (includes HOLD, DELIVERING, etc.)

        $totalAllocated = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('sales_order_id', $soId)
            ->whereNotIn('status', ['CANCELLED'])
            ->sum('qty_ready');

        $totalDelivered = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('sales_order_id', $soId)
            ->where('status', 'DELIVERED')
            ->sum('qty_ready');

        $totalHold = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('sales_order_id', $soId)
            ->whereNotIn('status', ['CANCELLED'])
            ->sum('qty_hold');

        $newStatus = $so->status;

        if ($totalDOs === 0 || $activeDOs === 0) {
            // No DOs at all (all hard-deleted) OR all DOs are explicitly CANCELLED → SO is cancelled
            $newStatus = 'CANCELLED';
        } else {
            // We have active DOs ($activeDOs > 0)
            if ($so->status === 'CANCELLED') {
                $newStatus = 'APPROVED';
            }
            // Check if fully delivered
            if ($totalDelivered >= $so->qty && $so->qty > 0) {
                $newStatus = 'COMPLETED';
            } elseif ($so->status === 'COMPLETED' && $totalDelivered < $so->qty) {
                // Revert if was wrongly completed
                $newStatus = 'APPROVED';
            }
        }

        $so->update([
            'status'        => $newStatus,
            'fulfilled_qty' => $totalAllocated,
            'hold_qty'      => $totalHold,
            'updated_at'    => now()
        ]);
    }


    /**
     * Hard delete a Sales Order (Superadmin / Developer only).
     * Reverses all stock: RESERVED → AVAILABLE, SOLD → AVAILABLE
     * Deletes all associated DOs and StockOuts.
     */
    public function destroy(Request $request, SalesOrder $salesOrder)
    {
        $user = $request->user();
        if (!in_array(strtolower($user->role), ['superadmin', 'developer'])) {
            return response()->json(['message' => 'Hanya Superadmin dan Developer yang bisa menghapus SO.'], 403);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($salesOrder) {
            // Get all DOs for this SO
            $doIds = \Illuminate\Support\Facades\DB::table('delivery_orders')
                ->where('sales_order_id', $salesOrder->id)
                ->pluck('id');

            // 1. Release RESERVED stock
            \App\Models\InventoryItem::whereIn('reserved_for_do_id', $doIds)
                ->where('status', 'RESERVED')
                ->update([
                    'status' => 'AVAILABLE',
                    'reserved_for_do_id' => null,
                ]);

            // 2. Reverse SOLD items back to AVAILABLE
            $doNumbers = \Illuminate\Support\Facades\DB::table('delivery_orders')
                ->where('sales_order_id', $salesOrder->id)
                ->pluck('do_number');

            $stockOutIds = \App\Models\StockOut::whereIn('do_number', $doNumbers)->pluck('id');

            foreach ($stockOutIds as $stockOutId) {
                $stockOut = \App\Models\StockOut::find($stockOutId);
                if (!$stockOut) continue;

                $updated = \App\Models\InventoryItem::where('stock_out_id', $stockOut->id)
                    ->where('status', 'SOLD')
                    ->update([
                        'status' => 'AVAILABLE',
                        'buyer_id' => null,
                        'sold_at' => null,
                        'warranty_start_date' => null,
                        'warranty_end_date' => null,
                        'reserved_for_do_id' => null,
                        'stock_out_id' => null,
                        'invoice_number' => '-',
                        'serial_number' => '-',
                    ]);

                if ($updated === 0) {
                    if ($stockOut->invoice_number_external) {
                        \App\Models\InventoryItem::where('product_id', $stockOut->product_id)
                            ->where('invoice_number', $stockOut->invoice_number_external)
                            ->where('status', 'SOLD')
                            ->update([
                                'status' => 'AVAILABLE',
                                'buyer_id' => null,
                                'sold_at' => null,
                                'warranty_start_date' => null,
                                'warranty_end_date' => null,
                                'reserved_for_do_id' => null,
                                'stock_out_id' => null,
                                'invoice_number' => '-',
                                'serial_number' => '-',
                            ]);
                    } else {
                        \App\Models\InventoryItem::where('product_id', $stockOut->product_id)
                            ->where('invoice_number', 'LIKE', $stockOut->invoice_prefix . '-%')
                            ->whereRaw("CAST(regexp_replace(invoice_number, '^.*-', '') AS INTEGER) BETWEEN ? AND ?", [
                                $stockOut->invoice_start_number,
                                $stockOut->invoice_end_number
                            ])
                            ->where('status', 'SOLD')
                            ->update([
                                'status' => 'AVAILABLE',
                                'buyer_id' => null,
                                'sold_at' => null,
                                'warranty_start_date' => null,
                                'warranty_end_date' => null,
                                'reserved_for_do_id' => null,
                                'stock_out_id' => null,
                                'invoice_number' => '-',
                                'serial_number' => '-',
                            ]);
                    }
                }
            }

            // 3. Delete StockOuts linked to these DOs (match by do_number)
            \App\Models\StockOut::whereIn('do_number', $doNumbers)->delete();

            // 4. Hard delete all DOs
            \Illuminate\Support\Facades\DB::table('delivery_orders')
                ->where('sales_order_id', $salesOrder->id)
                ->delete();

            // 5. Hard delete the SO
            $salesOrder->delete();
        });


        \App\Models\AuditLog::record(
            'deleted',
            'Sales Orders',
            "Menghapus Sales Order #{$salesOrder->so_number} beserta semua DO dan stok dikembalikan.",
            $salesOrder->toArray(),
            [],
            $salesOrder->id
        );

        return response()->json(['message' => 'Sales Order dan semua DO terkait berhasil dihapus. Stok telah dikembalikan.']);
    }

    public function computeDynamicQuantities($so)
    {
        // Always compute from actual delivery_orders in DB (real-time, never stale)
        $db = \Illuminate\Support\Facades\DB::table('delivery_orders')
            ->where('sales_order_id', $so->id)
            ->whereNotIn('status', ['CANCELLED'])
            ->selectRaw('COALESCE(SUM(qty_ready), 0) as total_ready, COALESCE(SUM(qty_hold), 0) as total_hold, COUNT(*) as total_dos')
            ->first();

        $totalReady = (int)($db->total_ready ?? 0);
        $totalHold  = (int)($db->total_hold ?? 0);
        $hasDOs     = ($db->total_dos ?? 0) > 0;

        if ($hasDOs) {
            $so->ready_do_qty = $totalReady;
            $so->hold_bo_qty  = $totalHold;
        } else {
            // No active DOs — estimate from available stock
            if ($so->status === 'APPROVED') {
                $availableStock = \App\Models\InventoryItem::where('product_id', $so->product_id)
                                    ->where('status', 'AVAILABLE')
                                    ->count();
                $so->ready_do_qty = min($so->qty, $availableStock);
                $so->hold_bo_qty  = max(0, $so->qty - $availableStock);
            } else {
                $so->ready_do_qty = 0;
                $so->hold_bo_qty  = 0;
            }
        }

        // Also keep the stored columns in sync so syncStatus stays accurate
        if ($so->fulfilled_qty != $totalReady || $so->hold_qty != $totalHold) {
            \Illuminate\Support\Facades\DB::table('sales_orders')
                ->where('id', $so->id)
                ->update([
                    'fulfilled_qty' => $totalReady,
                    'hold_qty'      => $totalHold,
                    'updated_at'    => now(),
                ]);
            $so->fulfilled_qty = $totalReady;
            $so->hold_qty      = $totalHold;
        }

        return $so;
    }

    public function show(SalesOrder $salesOrder)
    {
        $salesOrder->load(['product', 'requester', 'approver', 'customer']);
        $this->computeDynamicQuantities($salesOrder);
        return response()->json($salesOrder);
    }

    /**
     * GET /sales-orders/by-so/{so_number}
     * Surat Jalan berdasarkan data SO (bukan DO).
     * Menggabungkan semua item pada so_number yang sama.
     */
    public function showBySoNumber($so_number)
    {
        $sos = SalesOrder::with(['product', 'customer.customerProfile'])
            ->where('so_number', $so_number)
            ->get();

        if ($sos->isEmpty()) {
            return response()->json(['message' => 'SO tidak ditemukan'], 404);
        }

        $first = $sos->first();
        $this->computeDynamicQuantities($first);

        $items = $sos->map(function ($so) {
            return [
                'kode' => $so->product?->sn_code,
                'nama' => $so->product?->name,
                'ket'  => $so->notes ?: ucfirst(str_replace('_', ' ', $so->type)),
                'qty'  => (int) $so->qty,
                'satuan' => 'Pcs',
            ];
        });

        $customer = $first->customer;

        return response()->json([
            'so_number' => $first->so_number,
            'created_at' => $first->created_at,
            'requester_name' => $first->requester?->name,
            'customer_name' => $customer?->name,
            'requester_address' => $customer?->customerProfile?->alamat ?? 'Alamat tidak tersedia',
            'memo' => $first->notes ?? '-',
            'items' => $items,
            'pesan' => 'PEMBAYARAN DIANGGAP SAH APABILA DANA SUDAH MASUK DI REKENING PT. MAJESTY ENERBION NUSANTARA',
        ]);
    }
}

