<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\InventoryItem;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClaimController extends Controller
{
    public function index(Request $request)
    {
        $query = Claim::with(['inventoryItem.product', 'inventoryItem.buyer.area', 'inventoryItem.stockOut', 'product', 'claimant', 'reviewer', 'directorReviewer', 'managerReviewer', 'replacementItem']);
        $user = $request->user();

        // Filter by role
        $role = strtolower($user->role);
        \Illuminate\Support\Facades\Log::info("ClaimController index: user role is $role");

        if ($role === 'customer') {
            $query->whereHas('inventoryItem', function($q) use ($user) {
                $q->where('buyer_id', $user->id);
            });
        } elseif ($role === 'drm') {
            $query->where(function($q) use ($user) {
                $q->where('claimant_id', $user->id)
                  ->orWhereHas('inventoryItem.buyer.customerProfile', function($cq) use ($user) {
                      $cq->where('drm_id', $user->id);
                  });
            });
        } elseif ($role === 'ddm') {
            // DDM sees all
        } elseif ($role === 'warehouse') {
            $query->whereIn('status', ['APPROVED', 'REPLACED', 'COMPLETED']);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        return response()->json(['data' => $query->orderBy('id')->get()]);
    }

    public function show(Claim $claim)
    {
        return response()->json(
            $claim->load([
                'inventoryItem.product',
                'inventoryItem.buyer.area',
                'inventoryItem.stockOut',
                'product',
                'claimant',
                'reviewer',
                'directorReviewer',
                'managerReviewer',
                'replacementItem',
            ])
        );
    }

    /**
     * Single claim by invoice number.
     */
    public function store(Request $request)
    {
        $request->validate([
            'serial_number'  => 'nullable|string',
            'invoice_number' => 'nullable|string',
            'reason'         => 'required|string',
            'damage_date'    => 'required|date',
            'delivery_date'  => 'required|date',
            'photo'          => 'required|image|max:2048',
        ]);

        if ($request->filled('damage_date') && $request->filled('delivery_date')) {
            $damage = \Carbon\Carbon::parse($request->damage_date);
            $delivery = \Carbon\Carbon::parse($request->delivery_date);
            if ($damage->lt($delivery)) {
                return response()->json(['message' => 'Tanggal kerusakan tidak boleh sebelum tanggal kirim.'], 422);
            }
        }

        if ($request->filled('serial_number')) {
            $item = InventoryItem::where('serial_number', $request->serial_number)->first();
            if (!$item) {
                return response()->json(['message' => 'Serial Number tidak ditemukan.'], 404);
            }
        } else {
            $item = InventoryItem::where('invoice_number', $request->invoice_number)->first();
            if (!$item) {
                return response()->json(['message' => 'Invoice number tidak ditemukan.'], 404);
            }
        }

        $validation = $this->validateClaimItem($item);
        if ($validation) return $validation;

        // Handle photo upload
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('claims', 'public');
        }

        // Set claimant_id as the user who submitted the claim (Staff/DRM/DDM)
        $claimantId = $request->user()->id;

        $claim = Claim::create([
            'claim_number'      => Claim::generateClaimNumber(),
            'inventory_item_id' => $item->id,
            'product_id'        => $item->product_id,
            'claimant_id'       => $claimantId,
            'status'            => 'PENDING',
            'reason'            => $request->reason,
            'damage_date'       => $request->damage_date,
            'delivery_date'     => $request->delivery_date,
            'photo_path'        => $photoPath,
        ]);

        // Notify admin
        $admins = User::where('role', 'operasional')->get();
        foreach ($admins as $admin) {
            Notification::send($admin->id, 'claim_created', 'Claim Baru',
                "Claim {$claim->claim_number} untuk SN {$item->serial_number} dari {$request->user()->name}",
                ['claim_id' => $claim->id]
            );
        }

        // Record Audit Log
        \App\Models\AuditLog::record(
            'created',
            'Claims',
            "Membuat Claim #{$claim->claim_number} | SN: {$item->serial_number} ({$claim->claimant?->name})",
            [],
            $claim->toArray(),
            $claim->id
        );

        return response()->json($claim->load(['inventoryItem.product', 'claimant']), 201);
    }

    public function bulkStore(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.invoice_number' => 'required|string',
            'items.*.reason' => 'required|string',
            'items.*.damage_date' => 'required|date',
            'items.*.delivery_date' => 'required|date',
            'items.*.serial_number' => 'nullable|string',
            'items.*.buyer_id' => 'nullable|integer',
        ]);

        $created = [];
        $errors = [];

        DB::transaction(function () use ($request, &$created, &$errors) {
            $itemsData = $request->input('items');
            $filesData = $request->file('items') ?? [];
            
            // Generate a single base claim number for this bulk transaction
            $lastClaim = Claim::whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->orderBy('id', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastClaim) {
                $parts = explode('-', $lastClaim->claim_number);
                if (count($parts) >= 3) {
                    $nextNumber = intval($parts[2]) + 1;
                }
            }

            $dateStr = now()->format('Ymd');
            $baseClaimNumber = "CLM-{$dateStr}-" . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
            
            $totalItems = count($itemsData);
            
            foreach ($itemsData as $idx => $entry) {
                // Suffix lettering for grouping (A, B, C, etc.)
                $suffix = $totalItems > 1 ? '-' . chr(65 + $idx) : ''; 
                $claimNumber = $baseClaimNumber . $suffix;
                
                $serialNumber = $entry['serial_number'] ?? null;
                $invoiceNumber = $entry['invoice_number'] ?? null;
                
                $item = null;
                if (!empty($serialNumber)) {
                    $item = InventoryItem::where('serial_number', $serialNumber)->first();
                } else if (!empty($invoiceNumber)) {
                    $item = InventoryItem::where('invoice_number', $invoiceNumber)->first();
                }
                
                if (!$item) {
                    $errors[] = "Baterai " . ($serialNumber ?? $invoiceNumber) . " tidak ditemukan.";
                    continue;
                }

                if (!empty($entry['damage_date']) && !empty($entry['delivery_date'])) {
                    $damage = \Carbon\Carbon::parse($entry['damage_date']);
                    $delivery = \Carbon\Carbon::parse($entry['delivery_date']);
                    if ($damage->lt($delivery)) {
                        $errors[] = ($serialNumber ?? $invoiceNumber) . ": Tanggal kerusakan tidak boleh sebelum tanggal kirim.";
                        continue;
                    }
                }

                if (!isset($filesData[$idx]['photo'])) {
                    $errors[] = ($serialNumber ?? $invoiceNumber) . ": Foto bukti wajib dilampirkan.";
                    continue;
                }

                $validation = $this->validateClaimItem($item);
                if ($validation) {
                    $errors[] = ($serialNumber ?? $invoiceNumber) . ": " . json_decode($validation->getContent(), true)['message'];
                    continue;
                }
                
                // Handle photo
                $photoPath = $filesData[$idx]['photo']->store('claims', 'public');
                
                $claim = Claim::create([
                    'claim_number'      => $claimNumber,
                    'inventory_item_id' => $item->id,
                    'product_id'        => $item->product_id,
                    'claimant_id'       => $request->user()->id,
                    'status'            => 'PENDING',
                    'reason'            => $entry['reason'],
                    'damage_date'       => $entry['damage_date'] ?? null,
                    'delivery_date'     => $entry['delivery_date'] ?? null,
                    'photo_path'        => $photoPath,
                ]);
                
                $created[] = $claim->claim_number;
                
                // Record Audit Log
                \App\Models\AuditLog::record(
                    'created',
                    'Claims',
                    "Membuat Claim #{$claim->claim_number} | SN: {$item->serial_number} ({$request->user()->name})",
                    [],
                    $claim->toArray(),
                    $claim->id
                );
            }
            
            // Notify admins
            if (!empty($created)) {
                $admins = User::where('role', 'operasional')->get();
                foreach ($admins as $admin) {
                    Notification::send($admin->id, 'bulk_claim', 'Bulk Claim Baru',
                        count($created) . " claims baru dari {$request->user()->name}",
                        ['claim_numbers' => $created]
                    );
                }
            }
        });

        return response()->json([
            'message' => count($created) . ' claims berhasil dibuat.',
            'created' => $created,
            'errors' => $errors,
        ], 201);
    }

    /**
     * Admin review: approve, decline, or forward to goodwill.
     */
    public function review(Request $request, Claim $claim)
    {
        $request->validate([
            'action' => 'required|in:approve,decline',
            'admin_notes' => 'nullable|string',
            'decline_reason' => 'required_if:action,decline|nullable|string',
        ]);

        if ($claim->status !== 'PENDING') {
            return response()->json(['message' => 'Claim bukan status PENDING.'], 422);
        }

        DB::transaction(function () use ($request, $claim) {
            $action = $request->action;

            $claim->update([
                'admin_notes' => $request->admin_notes,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'status' => match ($action) {
                    'approve' => 'NEED_DIRECTOR_APPROVAL',
                    'decline' => 'DECLINED',
                },
                'decline_reason' => $action === 'decline' ? $request->decline_reason : null,
            ]);

            // Record Audit Log
            \App\Models\AuditLog::record(
                'updated',
                'Claims',
                "Review admin untuk Claim #{$claim->claim_number}: " . strtoupper($request->action),
                [],
                ['action' => $request->action, 'status' => $claim->status],
                $claim->id
            );

            if ($action === 'approve') {
                // Notify direktur
                $direkturs = User::where('role', 'direktur')->get();
                foreach ($direkturs as $dir) {
                    Notification::send($dir->id, 'goodwill_request', 'Persetujuan Klaim',
                        "Claim {$claim->claim_number} disetujui oleh Operasional. Membutuhkan persetujuan Direktur.",
                        ['claim_id' => $claim->id]
                    );
                }
            }

            if ($action === 'decline') {
                // Notify claimant
                Notification::send($claim->claimant_id, 'claim_declined', 'Claim Ditolak',
                    "Claim {$claim->claim_number} ditolak. Alasan: {$request->decline_reason}",
                    ['claim_id' => $claim->id]
                );

                // Forward to sales manager
                $managers = User::where('role', 'DDM')->get();
                foreach ($managers as $mgr) {
                    Notification::send($mgr->id, 'claim_declined_review', 'Claim Ditolak - Review',
                        "Claim {$claim->claim_number} ditolak oleh admin. Silakan review.",
                        ['claim_id' => $claim->id]
                    );
                }
            }
        });

        return response()->json($claim->fresh()->load(['inventoryItem.product', 'claimant', 'reviewer']));
    }

    /**
     * Sales Manager can escalate declined claims to goodwill.
     */
    public function managerReview(Request $request, Claim $claim)
    {
        $request->validate([
            'action' => 'required|in:escalate_goodwill,confirm_decline',
            'manager_notes' => 'nullable|string',
        ]);

        if ($claim->status !== 'DECLINED') {
            return response()->json(['message' => 'Claim bukan status DECLINED.'], 422);
        }

        $claim->update([
            'manager_notes' => $request->manager_notes,
            'manager_reviewed_by' => $request->user()->id,
            'status' => $request->action === 'escalate_goodwill' ? 'NEED_DIRECTOR_APPROVAL' : 'DECLINED',
        ]);

        if ($request->action === 'escalate_goodwill') {
            $direkturs = User::where('role', 'direktur')->get();
            foreach ($direkturs as $dir) {
                Notification::send($dir->id, 'goodwill_escalated', 'Eskalasi Persetujuan Klaim',
                    "Claim {$claim->claim_number} diajukan ke Direktur oleh Sales Manager.",
                    ['claim_id' => $claim->id]
                );
            }
        }

        // Record Audit Log
        \App\Models\AuditLog::record(
            'updated',
            'Claims',
            "Review manager untuk Claim #{$claim->claim_number}: " . ($request->action === 'escalate_goodwill' ? 'ESKALASI PERSETUJUAN DIREKTUR' : 'KONFIRMASI TOLAK'),
            [],
            ['action' => $request->action, 'status' => $claim->status],
            $claim->id
        );

        return response()->json($claim->fresh()->load(['inventoryItem.product', 'claimant']));
    }

    /**
     * Direktur approves/declines goodwill claims.
     */
    public function directorReview(Request $request, Claim $claim)
    {
        $request->validate([
            'action' => 'required|in:approve,decline',
            'director_notes' => 'nullable|string',
        ]);

        if ($claim->status !== 'NEED_DIRECTOR_APPROVAL') {
            return response()->json(['message' => 'Claim bukan status NEED_DIRECTOR_APPROVAL.'], 422);
        }

        DB::transaction(function () use ($request, $claim) {
            $claim->update([
                'director_notes' => $request->director_notes,
                'director_reviewed_by' => $request->user()->id,
                'director_reviewed_at' => now(),
                'status' => $request->action === 'approve' ? 'DO_IN_PROGRESS' : 'DECLINED',
            ]);

            if ($request->action === 'approve') {
                // 1. Create SalesOrder representing the replacement
                $so = \App\Models\SalesOrder::create([
                    'so_number'    => $claim->claim_number,
                    'customer_id'  => $claim->inventoryItem->buyer_id,
                    'requester_id' => $claim->claimant_id,
                    'product_id'   => $claim->product_id,
                    'qty'          => 1,
                    'status'       => 'APPROVED',
                    'type'         => 'per_distribusi',
                    'unit_price'   => 0,
                    'total_price'  => 0,
                    'notes'        => 'Ganti barang klaim garansi: ' . $claim->claim_number,
                ]);

                // 2. Auto-generate DeliveryOrder in WAITING_APPROVAL status
                $soController = new \App\Http\Controllers\Api\SalesOrderController();
                $soController->processDeliveryOrder($so);

                // Notify operasional + accounting to validate DO
                $admins = User::whereIn('role', ['operasional', 'admin_accounting'])->get();
                foreach ($admins as $admin) {
                    Notification::send($admin->id, 'claim_do_waiting_approval', 'DO Klaim Menunggu Validasi',
                        "DO untuk penggantian klaim {$claim->claim_number} telah dibuat. Silakan divalidasi.",
                        ['claim_id' => $claim->id, 'so_number' => $claim->claim_number]
                    );
                }
            } else {
                // Notify admin + claimant of rejection
                Notification::send($claim->claimant_id, 'claim_declined', 'Klaim Ditolak Direktur',
                    "Klaim {$claim->claim_number} ditolak oleh Direktur.",
                    ['claim_id' => $claim->id]
                );

                $admins = User::where('role', 'operasional')->get();
                foreach ($admins as $admin) {
                    Notification::send($admin->id, 'claim_declined', 'Klaim Ditolak Direktur',
                        "Klaim {$claim->claim_number} ditolak oleh Direktur. Tidak ada penggantian.",
                        ['claim_id' => $claim->id]
                    );
                }
            }

            // Record Audit Log
            \App\Models\AuditLog::record(
                'updated',
                'Claims',
                "Review direktur untuk Claim #{$claim->claim_number}: " . strtoupper($request->action),
                [],
                ['action' => $request->action, 'status' => $claim->status],
                $claim->id
            );
        });

        return response()->json($claim->fresh()->load(['inventoryItem.product', 'claimant']));
    }

    /**
     * Warehouse: list claims ready for replacement.
     */
    public function replacementQueue(Request $request)
    {
        $claims = Claim::with(['inventoryItem.product', 'inventoryItem.buyer.area', 'product', 'claimant'])
            ->whereIn('status', ['APPROVED'])
            ->latest()
            ->get();

        return response()->json(['data' => $claims]);
    }

    /**
     * Warehouse processes replacement — creates new battery that inherits remaining warranty.
     */
    public function processReplacement(Request $request, Claim $claim)
    {
        if ($claim->status !== 'APPROVED') {
            return response()->json(['message' => 'Claim belum disetujui.'], 422);
        }

        $oldItem = $claim->inventoryItem;
        $product = $claim->product;

        // Optional explicit replacement unit — may be any AVAILABLE unit of ANY product
        // (e.g. when the claimed model is discontinued and its own stock is exhausted).
        if ($request->filled('replacement_item_id')) {
            $request->validate([
                'replacement_item_id' => 'required|integer|exists:inventory_items,id',
            ]);

            $availableItem = InventoryItem::where('id', $request->input('replacement_item_id'))
                ->where('status', 'AVAILABLE')
                ->first();

            if (!$availableItem) {
                return response()->json(['message' => 'Unit pengganti yang dipilih tidak tersedia (bukan status AVAILABLE).'], 422);
            }

            if ($availableItem->id === $oldItem->id) {
                return response()->json(['message' => 'Unit pengganti tidak boleh unit yang sama dengan unit yang diklaim.'], 422);
            }
        } else {
            // Find an available item to use as replacement (same product auto-pick)
            $availableItem = InventoryItem::where('product_id', $product->id)
                ->where('status', 'AVAILABLE')
                ->first();
        }

        if (!$availableItem) {
            return response()->json(['message' => 'Tidak ada stok tersedia untuk penggantian.'], 422);
        }

        $oldWarrantyStart = $oldItem->warranty_start_date;
        $oldWarrantyEnd   = $oldItem->warranty_end_date;

        DB::transaction(function () use ($claim, $oldItem, $availableItem, $oldWarrantyStart, $oldWarrantyEnd) {
            // Get product prefix and invoice suffix
            $product = $claim->product;
            $prefix = $product?->getInvoicePrefix() ?? '';
            
            $startNum = 0;
            if ($oldItem->invoice_number) {
                $parts = preg_split('/[\-\/]/', $oldItem->invoice_number);
                $startNum = (int) end($parts);
            }

            // Get original DO number from old item's stockOut to link it
            $originalDoNumber = $oldItem->stockOut?->do_number ?? null;

            // 1. Create StockOut record with original invoice, DO and type CLAIM
            //    product_id follows the replacement unit's actual product (cross-product swap safe)
            $stockOut = \App\Models\StockOut::create([
                'product_id'              => $availableItem->product_id ?? $claim->product_id,
                'type'                    => 'CLAIM',
                'qty'                     => 1,
                'buyer_id'                => $oldItem->buyer_id,
                'sold_date'               => now(),
                'invoice_prefix'          => $prefix,
                'invoice_start_number'    => $startNum,
                'invoice_end_number'      => $startNum,
                'invoice_number_external' => $oldItem->invoice_number,
                'do_number'               => $originalDoNumber,
                'created_by'              => auth()->id(),
                'notes'                   => 'CLAIM: ' . $claim->claim_number . ' | Penggantian SN ' . $oldItem->serial_number . ' → SN ' . $availableItem->serial_number,
            ]);

            // 2. Mark old item as PENDING_SCRAP and link it to the warranty replacement
            $updateData = [
                'warranty_start_date' => null,
                'warranty_end_date' => null,
                'notes' => 'Baterai claim (Garansi dialokasikan ke unit pengganti dengan SN ' . $availableItem->serial_number . ')'
            ];
            if ($oldItem->status !== 'SCRAP') {
                $updateData['status'] = 'PENDING_SCRAP';
            }
            $oldItem->update($updateData);

            // 3. Update replacement item — inherit warranty, copy invoice number, and link to StockOut & Old Item
            $availableItem->update([
                'status'                  => 'SOLD',
                'buyer_id'                => $oldItem->buyer_id,
                'invoice_number'          => $oldItem->invoice_number, // stays attached to original invoice!
                'sold_at'                 => now(),
                'warranty_start_date'     => $oldWarrantyStart,
                'warranty_end_date'       => $oldWarrantyEnd,
                'replacement_for_item_id' => $oldItem->id,
                'stock_out_id'            => $stockOut->id, // link to StockOut record!
                'notes'                   => 'Penggantian garansi untuk ' . $oldItem->invoice_number . ' (Claim ' . $claim->claim_number . ')',
            ]);

            // 4. Update claim (fully COMPLETED if old battery is already settled in Scrap Management)
            $newClaimStatus = ($oldItem->status === 'SCRAP') ? 'COMPLETED' : 'PENDING_SCRAP_SETTLEMENT';
            
            $claim->update([
                'status' => $newClaimStatus,
                'replacement_item_id' => $availableItem->id,
                'completed_at' => ($newClaimStatus === 'COMPLETED') ? now() : null,
            ]);

            // Notify customer
            Notification::send($claim->claimant_id, 'replacement_done', 'Penggantian Selesai',
                "Baterai claim {$claim->claim_number} telah diganti. Invoice: {$availableItem->invoice_number}",
                ['claim_id' => $claim->id, 'new_invoice' => $availableItem->invoice_number]
            );

            // Record Audit Log
            \App\Models\AuditLog::record(
                'updated',
                'Claims',
                "Proses penggantian unit untuk Claim #{$claim->claim_number} ({$oldItem->invoice_number} → {$availableItem->serial_number})",
                [],
                ['old_item_id' => $oldItem->id, 'new_item_id' => $availableItem->id],
                $claim->id
            );
        });

        return response()->json([
            'message' => 'Penggantian berhasil.',
            'old_invoice' => $oldItem->invoice_number,
            'new_invoice' => $availableItem->invoice_number,
            'claim' => $claim->fresh()->load(['inventoryItem', 'replacementItem']),
        ]);
    }

    // ─── Helpers ─────────────────────────────────────────────────────

    private function validateClaimItem(InventoryItem $item)
    {
        if ($item->status !== 'SOLD') {
            return response()->json(['message' => 'Baterai ini belum terjual atau sudah di-claim.'], 422);
        }

        if (!$item->isWarrantyActive()) {
            return response()->json([
                'message' => 'Warranty sudah expired.',
                'warranty_end' => $item->warranty_end_date ? \Carbon\Carbon::parse($item->warranty_end_date)->toDateString() : null,
            ], 422);
        }

        if ($item->hasActiveClaim()) {
            return response()->json(['message' => 'Sudah ada claim aktif untuk invoice ini.'], 422);
        }

        return null;
    }

    /**
     * Parse bulk invoice input: "INV003, INV005-010, INV023"
     * Returns array of individual invoice identifiers.
     */
    private function parseBulkInvoices(string $input): array
    {
        $results = [];
        $parts = preg_split('/[,\s]+/', trim($input));

        foreach ($parts as $part) {
            $part = trim($part);
            if (empty($part)) continue;

            // Check for range: e.g. INV005-010 or 005-010
            if (preg_match('/^(.+?)(\d+)\s*-\s*(\d+)$/', $part, $matches)) {
                $prefix = $matches[1];
                $start = (int) $matches[2];
                $end = (int) $matches[3];
                $padLen = strlen($matches[2]);

                for ($i = $start; $i <= $end; $i++) {
                    $results[] = $prefix . str_pad($i, $padLen, '0', STR_PAD_LEFT);
                }
            } else {
                $results[] = $part;
            }
        }

        return array_unique($results);
    }

    /**
     * Get claims recap for printing the Warranty Application Form.
     */
    public function recap(Request $request)
    {
        $request->validate([
            'buyer_id' => 'required|exists:users,id',
            'month' => 'required|date_format:Y-m', // e.g. 2026-05
        ]);

        list($year, $month) = explode('-', $request->month);

        $claims = Claim::with([
            'inventoryItem.product', 
            'inventoryItem.buyer.area',
            'product', 
            'claimant'
        ])
        ->whereHas('inventoryItem', function($q) use ($request) {
            $q->where('buyer_id', $request->buyer_id);
        })
        ->whereYear('created_at', $year)
        ->whereMonth('created_at', $month)
        ->orderBy('created_at', 'asc')
        ->get();

        $buyer = User::with('area')->find($request->buyer_id);

        return response()->json([
            'customer_name' => $buyer->name,
            'city' => $buyer->area ? $buyer->area->name : '-',
            'period_month' => date('F', mktime(0, 0, 0, $month, 10)),
            'period_year' => $year,
            'claims' => $claims,
        ]);
    }
    public function update(Request $request, Claim $claim)
    {
        $user = $request->user();
        if (!in_array(strtolower($user->role), ['superadmin', 'developer'])) {
            return response()->json(['message' => 'Hanya Superadmin dan Developer yang dapat mengubah data Claim.'], 403);
        }

        $oldValues = $claim->toArray();
        $validated = $request->validate([
            'status'         => 'sometimes|string',
            'reason'         => 'sometimes|string',
            'admin_notes'    => 'nullable|string',
            'decline_reason' => 'nullable|string',
            'edit_reason'    => 'required|string|max:255',
        ]);

        $claim->update($validated);

        // Record Audit Log
        \App\Models\AuditLog::record(
            'updated',
            'Claims',
            "Mengubah data Claim #{$claim->claim_number}",
            $oldValues,
            $claim->fresh()->toArray(),
            $claim->id
        );

        return response()->json($claim);
    }

    public function bulkReview(Request $request)
    {
        $request->validate([
            'claims' => 'required|array',
            'claims.*.id' => 'required|exists:claims,id',
            'claims.*.action' => 'required|in:approve,decline',
            'claims.*.notes' => 'nullable|string',
            'claims.*.decline_reason' => 'nullable|string',
        ]);

        $user = $request->user();
        $role = strtolower($user->role);

        $results = [];

        DB::transaction(function () use ($request, $user, $role, &$results) {
            $claimsData = $request->input('claims');
            $approvedClaims = [];

            foreach ($claimsData as $entry) {
                $claim = Claim::findOrFail($entry['id']);
                $action = $entry['action'];
                $notes = $entry['notes'] ?? '';
                $declineReason = $entry['decline_reason'] ?? null;

                if ($claim->status === 'PENDING') {
                    $claim->update([
                        'admin_notes' => $notes,
                        'reviewed_by' => $user->id,
                        'reviewed_at' => now(),
                        'status' => $action === 'approve' ? 'NEED_DIRECTOR_APPROVAL' : 'DECLINED',
                        'decline_reason' => $action === 'decline' ? $declineReason : null,
                    ]);

                    if ($action === 'approve') {
                        $direkturs = User::where('role', 'direktur')->get();
                        foreach ($direkturs as $dir) {
                            Notification::send($dir->id, 'goodwill_request', 'Persetujuan Klaim',
                                "Claim {$claim->claim_number} disetujui oleh Operasional. Membutuhkan persetujuan Direktur.",
                                ['claim_id' => $claim->id]
                            );
                        }
                    } else {
                        Notification::send($claim->claimant_id, 'claim_declined', 'Claim Ditolak',
                            "Claim {$claim->claim_number} ditolak. Alasan: {$declineReason}",
                            ['claim_id' => $claim->id]
                        );
                    }
                } 
                elseif ($claim->status === 'NEED_DIRECTOR_APPROVAL') {
                    $claim->update([
                        'director_notes' => $notes,
                        'director_reviewed_by' => $user->id,
                        'director_reviewed_at' => now(),
                        'status' => $action === 'approve' ? 'DO_IN_PROGRESS' : 'DECLINED',
                        'decline_reason' => $action === 'decline' ? $declineReason : null,
                    ]);

                    if ($action === 'approve') {
                        $approvedClaims[] = $claim;
                    } else {
                        Notification::send($claim->claimant_id, 'claim_declined', 'Klaim Ditolak Direktur',
                            "Klaim {$claim->claim_number} ditolak oleh Direktur.",
                            ['claim_id' => $claim->id]
                        );
                    }
                }
                elseif ($claim->status === 'DECLINED' && $role === 'ddm') {
                    $claim->update([
                        'manager_notes' => $notes,
                        'manager_reviewed_by' => $user->id,
                        'status' => $action === 'approve' ? 'NEED_DIRECTOR_APPROVAL' : 'DECLINED',
                    ]);
                }

                \App\Models\AuditLog::record(
                    'updated',
                    'Claims',
                    "Review bulk untuk Claim #{$claim->claim_number}: " . strtoupper($action),
                    [],
                    ['action' => $action, 'status' => $claim->status],
                    $claim->id
                );

                $results[] = $claim->fresh();
            }

            if (!empty($approvedClaims)) {
                $groups = [];
                foreach ($approvedClaims as $c) {
                    $baseNum = preg_replace('/-[A-Z]$/', '', $c->claim_number);
                    $groups[$baseNum][] = $c;
                }

                foreach ($groups as $baseNum => $claimsInGroup) {
                    $byProduct = [];
                    foreach ($claimsInGroup as $c) {
                        $byProduct[$c->product_id][] = $c;
                    }

                    foreach ($byProduct as $productId => $claimsForProduct) {
                        $qty = count($claimsForProduct);
                        $firstClaim = $claimsForProduct[0];

                        $so = \App\Models\SalesOrder::create([
                            'so_number'    => $baseNum,
                            'customer_id'  => $firstClaim->inventoryItem->buyer_id,
                            'requester_id' => $firstClaim->claimant_id,
                            'product_id'   => $productId,
                            'qty'          => $qty,
                            'status'       => 'APPROVED',
                            'type'         => 'per_distribusi',
                            'unit_price'   => 0,
                            'total_price'  => 0,
                            'notes'        => 'Ganti barang klaim garansi: ' . $baseNum . ' (Qty: ' . $qty . ')',
                        ]);

                        $soController = new \App\Http\Controllers\Api\SalesOrderController();
                        $soController->processDeliveryOrder($so);
                    }

                    $admins = User::whereIn('role', ['operasional', 'admin_accounting'])->get();
                    foreach ($admins as $admin) {
                        Notification::send($admin->id, 'claim_do_waiting_approval', 'DO Klaim Menunggu Validasi',
                            "DO untuk penggantian klaim bulk {$baseNum} telah dibuat. Silakan divalidasi.",
                            ['claim_numbers' => array_map(fn($c) => $c->claim_number, $claimsInGroup)]
                        );
                    }
                }
            }
        });

        return response()->json(['message' => 'Bulk review berhasil diproses.', 'data' => $results]);
    }
}
