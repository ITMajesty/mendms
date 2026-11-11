<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReturnOrder;
use App\Models\StockIn;
use App\Models\InventoryItem;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturnOrderController extends Controller
{
    public function index(Request $request)
    {
        $this->repairSalesOrderReturnStatuses();
        
        $user = $request->user();
        $query = ReturnOrder::with([
            'product',
            'distributor',
            'director',
            'operasionalReviewer',
            'stockIn',
        ])->latest();

        if (strtolower($user->role) === 'customer') {
            $query->where('distributor_id', $user->id);
        } elseif (strtolower($user->role) === 'drm') {
            $myCustomerIds = \App\Models\CustomerProfile::where('drm_id', $user->id)->pluck('user_id');
            $query->where(function($q) use ($user, $myCustomerIds) {
                $q->where('distributor_id', $user->id)
                  ->orWhereIn('distributor_id', $myCustomerIds);
            });
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $distributorId = $request->input('distributor_id') ?: $user->id;

        try {
            if ($request->has('items') && is_array($request->input('items'))) {
                $request->validate([
                    'distributor_id' => 'sometimes|nullable|exists:users,id',
                    'items' => 'required|array',
                    'items.*.product_id' => 'required|exists:products,id',
                    'items.*.qty' => 'required|integer|min:1',
                    'items.*.reason' => 'required|string',
                    'items.*.serial_numbers' => 'nullable',
                ]);
            } else {
                $request->validate([
                    'product_id'     => 'required|exists:products,id',
                    'qty'            => 'required|integer|min:1',
                    'reason'         => 'required|string',
                    'serial_numbers' => 'nullable',
                    'distributor_id' => 'sometimes|nullable|exists:users,id',
                ]);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error("Validation failed in ReturnOrderController::store: " . json_encode($e->errors()));
            return response()->json([
                'message' => 'Validation failed: ' . implode(', ', \Illuminate\Support\Arr::flatten($e->errors())),
                'errors' => $e->errors()
            ], 422);
        }

        if ($request->has('items') && is_array($request->input('items'))) {
            $created = [];
            DB::transaction(function () use ($request, $distributorId, &$created) {
                $items = $request->input('items');
                $today = now()->format('Ymd');
                $currentMonth = now()->format('Ym');

                $maxSeq = 0;
                $returnNumbers = ReturnOrder::where('return_number', 'like', "RET-{$currentMonth}%")->pluck('return_number');
                foreach ($returnNumbers as $num) {
                    if (preg_match('/RET-\d{8}-(\d+)/', $num, $matches)) {
                        $seq = intval($matches[1]);
                        if ($seq > $maxSeq) {
                            $maxSeq = $seq;
                        }
                    }
                }
                $nextNumber = $maxSeq + 1;

                foreach ($items as $idx => $item) {
                    $sequenceStr = str_pad($nextNumber + $idx, 4, '0', STR_PAD_LEFT);
                    $returnNumber = "RET-{$today}-{$sequenceStr}";

                    $returnOrder = ReturnOrder::create([
                        'return_number'  => $returnNumber,
                        'distributor_id' => $distributorId,
                        'product_id'     => $item['product_id'],
                        'qty'            => $item['qty'],
                        'reason'         => $item['reason'],
                        'serial_numbers' => isset($item['serial_numbers']) ? json_encode($item['serial_numbers']) : null,
                        'status'         => 'PENDING',
                    ]);

                    $this->linkReturnToSalesOrder($returnOrder);

                    $created[] = $returnOrder;

                    // Notify operasional
                    $operasionals = User::where('role', 'operasional')->get();
                    foreach ($operasionals as $op) {
                        Notification::send($op->id, 'return_pending', 'Pengajuan Return Baru',
                            "Return {$returnOrder->return_number} dari {$returnOrder->distributor?->name} menunggu persetujuan.",
                            ['return_id' => $returnOrder->id]
                        );
                    }

                    \App\Models\AuditLog::record(
                         'created', 'Returns',
                         "Membuat Return Order #{$returnOrder->return_number} | Produk: {$returnOrder->product?->name}",
                         [], $returnOrder->toArray(), $returnOrder->id
                    );
                }
            });

            return response()->json(['message' => count($created) . ' returns created successfully.', 'data' => $created], 201);
        }

        $request->validate([
            'product_id'     => 'required|exists:products,id',
            'qty'            => 'required|integer|min:1',
            'reason'         => 'required|string',
            'serial_numbers' => 'nullable',
            'distributor_id' => 'nullable|exists:users,id',
        ]);

        $today = now()->format('Ymd');
        $currentMonth = now()->format('Ym');

        $maxSeq = 0;
        $returnNumbers = ReturnOrder::where('return_number', 'like', "RET-{$currentMonth}%")->pluck('return_number');
        foreach ($returnNumbers as $num) {
            if (preg_match('/RET-\d{8}-(\d+)/', $num, $matches)) {
                $seq = intval($matches[1]);
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }
        $nextNumber = $maxSeq + 1;
        $sequenceStr = str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
        $returnNumber = "RET-{$today}-{$sequenceStr}";

        $returnOrder = ReturnOrder::create([
            'return_number'  => $returnNumber,
            'distributor_id' => $distributorId,
            'product_id'     => $request->product_id,
            'qty'            => $request->qty,
            'reason'         => $request->reason,
            'serial_numbers' => $request->serial_numbers ? json_encode($request->serial_numbers) : null,
            'status'         => 'PENDING',
        ]);

        $this->linkReturnToSalesOrder($returnOrder);

        // Notify operasional
        $operasionals = User::where('role', 'operasional')->get();
        foreach ($operasionals as $op) {
            Notification::send($op->id, 'return_pending', 'Pengajuan Return Baru',
                "Return {$returnOrder->return_number} dari {$returnOrder->distributor?->name} menunggu persetujuan.",
                ['return_id' => $returnOrder->id]
            );
        }

        \App\Models\AuditLog::record(
            'created', 'Returns',
            "Membuat Return Order #{$returnOrder->return_number} | Produk: {$returnOrder->product?->name}",
            [], $returnOrder->toArray(), $returnOrder->id
        );

        return response()->json($returnOrder->load('product'), 201);
    }

    /**
     * Step 1: Operasional reviews return (approve → NEED_DIRECTOR_APPROVAL, reject → REJECTED).
     */
    public function operasionalReview(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'notes'  => 'nullable|string',
        ]);

        $returnOrder = ReturnOrder::findOrFail($id);

        if ($returnOrder->status !== 'PENDING') {
            return response()->json(['message' => 'Return bukan status PENDING.'], 422);
        }

        DB::transaction(function () use ($request, $returnOrder) {
            $newStatus = $request->action === 'approve' ? 'NEED_DIRECTOR_APPROVAL' : 'REJECTED';

            $returnOrder->update([
                'status'                  => $newStatus,
                'operasional_reviewed_by' => $request->user()->id,
                'operasional_reviewed_at' => now(),
            ]);

            if ($request->action === 'approve') {
                // Notify direktur
                $direkturs = User::where('role', 'direktur')->get();
                foreach ($direkturs as $dir) {
                    Notification::send($dir->id, 'return_director_review', 'Return Menunggu Persetujuan Direktur',
                        "Return {$returnOrder->return_number} disetujui Operasional. Menunggu persetujuan Direktur.",
                        ['return_id' => $returnOrder->id]
                    );
                }
            } else {
                // Notify distributor
                Notification::send($returnOrder->distributor_id, 'return_rejected', 'Return Ditolak',
                    "Return {$returnOrder->return_number} ditolak oleh Operasional.",
                    ['return_id' => $returnOrder->id]
                );
            }

            \App\Models\AuditLog::record(
                'updated', 'Returns',
                "Review Operasional untuk Return #{$returnOrder->return_number}: " . strtoupper($request->action),
                [], ['status' => $returnOrder->status], $returnOrder->id
            );
        });

        return response()->json($returnOrder->fresh()->load(['product', 'distributor', 'operasionalReviewer']));
    }

    /**
     * Step 2: Direktur reviews return (approve → auto generate StockIn PENDING, reject → REJECTED).
     */
    public function directorReview(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'notes'  => 'nullable|string',
        ]);

        $returnOrder = ReturnOrder::findOrFail($id);

        if ($returnOrder->status !== 'NEED_DIRECTOR_APPROVAL') {
            return response()->json(['message' => 'Return bukan status NEED_DIRECTOR_APPROVAL.'], 422);
        }

        DB::transaction(function () use ($request, $returnOrder) {
            if ($request->action === 'approve') {
                // Auto-generate StockIn record (status PENDING – Accounting must approve)
                $product = \App\Models\Product::findOrFail($returnOrder->product_id);

                $stockIn = StockIn::create([
                    'product_id'    => $returnOrder->product_id,
                    'qty'           => $returnOrder->qty,
                    'source'        => 'RETURN: ' . $returnOrder->return_number,
                    'received_date' => now()->toDateString(),
                    'created_by'    => $request->user()->id,
                    'notes'         => 'Barang retur dari ' . ($returnOrder->distributor?->name ?? '—') . ' | Return: ' . $returnOrder->return_number,
                ]);

                // Find existing sold InventoryItem records matching the return.
                // Exclude previously returned units so they are not re-processed.
                $serialNumbers = $returnOrder->serial_numbers ? json_decode($returnOrder->serial_numbers, true) : [];
                if (!is_array($serialNumbers)) {
                    $serialNumbers = [];
                }

                $foundItems = collect();

                if (count($serialNumbers) > 0) {
                    $foundItems = InventoryItem::where('product_id', $returnOrder->product_id)
                        ->where('buyer_id', $returnOrder->distributor_id)
                        ->whereIn('serial_number', $serialNumbers)
                        ->where('status', 'SOLD')
                        ->where('is_returned', false)
                        ->get();
                }

                // If some items were not found by SN (or no SNs provided), find by distributor and product limit qty
                $neededQty = $returnOrder->qty - $foundItems->count();
                if ($neededQty > 0) {
                    $additionalItems = InventoryItem::where('product_id', $returnOrder->product_id)
                        ->where('buyer_id', $returnOrder->distributor_id)
                        ->where('status', 'SOLD')
                        ->where('is_returned', false)
                        ->whereNotIn('id', $foundItems->pluck('id'))
                        ->latest()
                        ->limit($neededQty)
                        ->get();
                    $foundItems = $foundItems->merge($additionalItems);
                }

                // Update the found items to PENDING_STOCK_IN
                foreach ($foundItems as $item) {
                    $item->update([
                        'status' => 'PENDING_STOCK_IN',
                        'stock_in_id' => $stockIn->id,
                    ]);
                }

                // If we still need more items (e.g. inventory mismatch), create placeholders
                $stillNeeded = $returnOrder->qty - $foundItems->count();
                for ($i = 0; $i < $stillNeeded; $i++) {
                    InventoryItem::create([
                        'product_id'    => $returnOrder->product_id,
                        'invoice_number'=> '-',
                        'serial_number' => $serialNumbers[$i] ?? '-',
                        'status'        => 'PENDING_STOCK_IN',
                        'stock_in_id'   => $stockIn->id,
                        'is_returned'   => true,
                        'notes'         => 'Placeholder created for missing return inventory item',
                    ]);
                }


                $returnOrder->update([
                    'status'      => 'PENDING_STOCK_IN',
                    'director_id' => $request->user()->id,
                    'reviewed_at' => now(),
                    'stock_in_id' => $stockIn->id,
                ]);

                // Notify accounting to approve StockIn
                $accountings = User::where('role', 'admin_accounting')->get();
                foreach ($accountings as $acc) {
                    Notification::send($acc->id, 'return_stock_in_pending', 'Barang Retur Masuk – Butuh Approval',
                        "Barang retur {$returnOrder->return_number} disetujui Direktur. Silakan setujui untuk memasukkan barang ke stock.",
                        ['return_id' => $returnOrder->id, 'stock_in_id' => $stockIn->id]
                    );
                }

                // Also notify distributor that return is reviewed by director
                Notification::send($returnOrder->distributor_id, 'return_director_approved', 'Return Disetujui Direktur',
                    "Return {$returnOrder->return_number} disetujui Direktur, menunggu verifikasi masuk stock oleh Accounting.",
                    ['return_id' => $returnOrder->id]
                );

                \App\Models\AuditLog::record(
                    'updated', 'Returns',
                    "Direktur menyetujui Return #{$returnOrder->return_number}. StockIn #{$stockIn->id} auto-generated (PENDING approval).",
                    [], ['status' => 'PENDING_STOCK_IN', 'stock_in_id' => $stockIn->id], $returnOrder->id
                );
            } else {
                $returnOrder->update([
                    'status'      => 'REJECTED',
                    'director_id' => $request->user()->id,
                    'reviewed_at' => now(),
                ]);

                Notification::send($returnOrder->distributor_id, 'return_rejected', 'Return Ditolak',
                    "Return {$returnOrder->return_number} ditolak oleh Direktur.",
                    ['return_id' => $returnOrder->id]
                );

                \App\Models\AuditLog::record(
                    'updated', 'Returns',
                    "Direktur menolak Return #{$returnOrder->return_number}.",
                    [], ['status' => 'REJECTED'], $returnOrder->id
                );
            }
        });

        return response()->json($returnOrder->fresh()->load(['product', 'distributor', 'director', 'stockIn']));
    }

    /**
     * Step 3: Accounting reviews/approves returned items entry to stock.
     */
    public function accountingApprove(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'notes'  => 'nullable|string',
        ]);

        $returnOrder = ReturnOrder::findOrFail($id);

        if ($returnOrder->status !== 'PENDING_STOCK_IN') {
            return response()->json(['message' => 'Return bukan status PENDING_STOCK_IN.'], 422);
        }

        DB::transaction(function () use ($request, $returnOrder) {
            if ($request->action === 'approve') {
                // Update InventoryItems status to AVAILABLE and reset to virgin stock.
                // Keep serial_number (it belongs to the battery) and keep stock_out_id
                // so the originating Stock Out stays "complete". Mark unit as returned.
                InventoryItem::where('stock_in_id', $returnOrder->stock_in_id)
                    ->where('status', 'PENDING_STOCK_IN')
                    ->update([
                        'status' => 'AVAILABLE',
                        'invoice_number' => '-',
                        'buyer_id' => null,
                        'sold_at' => null,
                        'warranty_start_date' => null,
                        'warranty_end_date' => null,
                        'reserved_for_do_id' => null,
                        'is_returned' => true,
                        'updated_at' => now(),
                    ]);


                $returnOrder->update([
                    'status' => 'APPROVED',
                ]);

                // Auto-allocate HOLD DOs for this product
                $stockInController = new \App\Http\Controllers\Api\StockInController();
                $stockInController->autoAllocateHoldDOs($returnOrder->product_id);

                // Notify distributor
                Notification::send($returnOrder->distributor_id, 'return_stock_in_approved', 'Barang Retur Masuk Stock',
                    "Barang retur {$returnOrder->return_number} telah disetujui oleh Accounting dan masuk ke stock.",
                    ['return_id' => $returnOrder->id]
                );

                \App\Models\AuditLog::record(
                    'updated', 'Returns',
                    "Accounting menyetujui barang retur masuk stock untuk Return #{$returnOrder->return_number}.",
                    [], ['status' => 'APPROVED'], $returnOrder->id
                );
            } else {
                // Revert actual items to SOLD, and delete placeholders
                $items = InventoryItem::where('stock_in_id', $returnOrder->stock_in_id)
                    ->where('status', 'PENDING_STOCK_IN')
                    ->get();
                
                foreach ($items as $item) {
                    /** @var \App\Models\InventoryItem $item */
                    if ($item->notes === 'Placeholder created for missing return inventory item') {
                        $item->delete();
                    } else {
                        $item->update([
                            'status' => 'SOLD',
                            'stock_in_id' => null,
                        ]);
                    }
                }

                $returnOrder->update([
                    'status' => 'REJECTED',
                ]);

                Notification::send($returnOrder->distributor_id, 'return_stock_in_rejected', 'Barang Retur Masuk Stock Ditolak',
                    "Pemasukan barang retur {$returnOrder->return_number} ditolak oleh Accounting.",
                    ['return_id' => $returnOrder->id]
                );

                \App\Models\AuditLog::record(
                    'updated', 'Returns',
                    "Accounting menolak barang retur masuk stock untuk Return #{$returnOrder->return_number}.",
                    [], ['status' => 'REJECTED'], $returnOrder->id
                );
            }
        });

        return response()->json($returnOrder->fresh()->load(['product', 'distributor', 'director', 'stockIn']));
    }

    /**
     * Legacy approve endpoint – kept for backward compatibility.
     * @deprecated Use operasionalReview + directorReview instead.
     */
    public function approve(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:APPROVED,REJECTED']);
        $returnOrder = ReturnOrder::findOrFail($id);

        $returnOrder->update([
            'status'      => $request->status,
            'director_id' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        \App\Models\AuditLog::record(
            'updated', 'Returns',
            "Review untuk Return Order #{$returnOrder->return_number}: " . strtoupper($request->status),
            [], ['status' => $request->status], $returnOrder->id
        );

        return response()->json($returnOrder);
    }

    public function update(Request $request, ReturnOrder $returnOrder)
    {
        $user = $request->user();
        if (!in_array(strtolower($user->role), ['superadmin', 'developer'])) {
            return response()->json(['message' => 'Hanya Superadmin dan Developer yang dapat mengubah data Return.'], 403);
        }

        $oldValues = $returnOrder->toArray();
        $validated = $request->validate([
            'qty'         => 'sometimes|integer|min:1',
            'reason'      => 'sometimes|string',
            'status'      => 'sometimes|string',
            'edit_reason' => 'required|string|max:255',
        ]);

        $returnOrder->update($validated);

        \App\Models\AuditLog::record(
            'updated', 'Returns',
            "Mengubah data Return Order #{$returnOrder->return_number}",
            $oldValues, $returnOrder->fresh()->toArray(), $returnOrder->id
        );

        return response()->json($returnOrder);
    }

    private function repairSalesOrderReturnStatuses()
    {
        try {
            try {
                \DB::statement("ALTER TABLE sales_orders DROP CONSTRAINT IF EXISTS sales_orders_status_check");
                \DB::statement("ALTER TABLE sales_orders ALTER COLUMN status TYPE varchar(50)");
            } catch (\Exception $e) {
                \Log::error("Failed to alter sales_orders status constraint: " . $e->getMessage());
            }

            $returns = ReturnOrder::where(function($q) {
                $q->where('reason', 'like', '%[RETURN SO:%')
                  ->orWhere('reason', 'like', '%[RETUR SO:%');
            })->get();

            foreach ($returns as $ret) {
                $reason = $ret->reason;
                if (preg_match('/\[RETURN SO:\s*(SO-[\w-]+)\]/i', $reason, $matches) || 
                    preg_match('/\[RETUR SO:\s*(SO-[\w-]+)\]/i', $reason, $matches)) {
                    $soNumber = $matches[1];
                    
                    $soItems = \App\Models\SalesOrder::where('so_number', $soNumber)->get();
                    foreach ($soItems as $soItem) {
                        if (in_array(strtoupper($soItem->status), ['COMPLETED', 'APPROVED', 'PENDING'])) {
                            $soItem->update([
                                'status' => 'RETURN',
                                'notes' => trim(($soItem->notes ? $soItem->notes . "\n" : "") . " [Returned whole SO with Return Order: {$ret->return_number}]")
                            ]);
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::error("Failed to repair SO return statuses: " . $e->getMessage());
        }
    }

    private function linkReturnToSalesOrder(ReturnOrder $returnOrder)
    {
        try {
            \DB::statement("ALTER TABLE sales_orders DROP CONSTRAINT IF EXISTS sales_orders_status_check");
            \DB::statement("ALTER TABLE sales_orders ALTER COLUMN status TYPE varchar(50)");
        } catch (\Exception $e) {
            \Log::error("Failed to alter sales_orders status constraint: " . $e->getMessage());
        }

        $reason = $returnOrder->reason ?? '';


        // 1. Check if returning whole SO
        if (preg_match('/\[RETURN SO:\s*(SO-[\w-]+)\]/i', $reason, $matches) || 
            preg_match('/\[RETUR SO:\s*(SO-[\w-]+)\]/i', $reason, $matches)) {
            $soNumber = $matches[1];
            
            // Get all items under this SO number
            $soItems = \App\Models\SalesOrder::where('so_number', $soNumber)->get();
            foreach ($soItems as $soItem) {
                /** @var \App\Models\SalesOrder $soItem */
                if (in_array(strtoupper($soItem->status), ['COMPLETED', 'APPROVED', 'PENDING'])) {
                    $soItem->update([
                        'status' => 'RETURN',
                        'notes' => trim(($soItem->notes ? $soItem->notes . "\n" : "") . " [Returned whole SO with Return Order: {$returnOrder->return_number}]")
                    ]);
                }
            }
        }

        // 2. Check if returning specific battery SN
        if (preg_match('/SN:\s*([^\s|\]]+)/i', $reason, $snMatches) && 
            preg_match('/DO:\s*([^\s|]+)/i', $reason, $doMatches)) {

            $sn = $snMatches[1];
            $doNumber = $doMatches[1];

            $do = \DB::table('delivery_orders')->where('do_number', $doNumber)->first();
            if (!$do && strpos($doNumber, '-') !== false) {
                // Try fuzzy lookup (strip backorder suffix)
                $parts = explode('-', $doNumber);
                if (count($parts) >= 3) {
                    $do = \DB::table('delivery_orders')
                        ->where('do_number', 'like', $parts[0] . '-' . $parts[1] . '-' . $parts[2] . '%')
                        ->first();
                }
            }

            if ($do) {
                $so = \App\Models\SalesOrder::find($do->sales_order_id);
                if ($so) {
                    $so->update([
                        'status' => 'RETURN',
                        'notes' => trim(($so->notes ? $so->notes . "\n" : "") . " [Baterai SN: {$sn} di-return dengan nomor return {$returnOrder->return_number}]")
                    ]);
                }
            }
        }
    }
}
