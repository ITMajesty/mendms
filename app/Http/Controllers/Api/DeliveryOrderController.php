<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryOrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $dos = DB::table('delivery_orders')
            ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('products', 'sales_orders.product_id', '=', 'products.id')
            ->leftJoin('users as requesters', 'sales_orders.requester_id', '=', 'requesters.id')
            ->leftJoin('users as customers', 'delivery_orders.customer_id', '=', 'customers.id')
            ->select(
                'delivery_orders.*',
                'sales_orders.so_number',
                'sales_orders.notes as so_notes',
                'sales_orders.type as so_type',
                'products.name as product_name',
                'products.id as product_id',
                'products.sn_code as product_sn_code',
                'requesters.name as requester_name',
                'requesters.id as requester_id',
                'customers.name as customer_name'
            )
            ->orderByDesc('delivery_orders.created_at');

        if (strtolower($request->user()->role) === 'customer') {
            $dos->where(function($q) use ($request) {
                $q->where('delivery_orders.customer_id', $request->user()->id)
                  ->orWhere('sales_orders.customer_id', $request->user()->id)
                  ->orWhere('sales_orders.requester_id', $request->user()->id);
            });
        } elseif (strtolower($request->user()->role) === 'drm') {
            $myCustomerIds = \App\Models\CustomerProfile::where('drm_id', $request->user()->id)->pluck('user_id');
            $dos->where(function($q) use ($request, $myCustomerIds) {
                $q->where('delivery_orders.customer_id', $request->user()->id)
                  ->orWhereIn('delivery_orders.customer_id', $myCustomerIds)
                  ->orWhere('sales_orders.requester_id', $request->user()->id);
            });
        }

        $results = $dos->get();

        // Format for frontend
        $formatted = $results->map(function ($do) {
            return [
                'id' => $do->id,
                'do_number' => $do->do_number,
                'qty_ready' => $do->qty_ready,
                'qty_hold' => $do->qty_hold,
                'status' => $do->status,
                'proof_delivery_path' => $do->proof_delivery_path ?? null,
                'proof_arrived_path' => $do->proof_arrived_path ?? null,
                'invoice_number' => $do->invoice_number ?? null,
                'invoice_proof_path' => $do->invoice_proof_path ?? null,
                'delivery_date' => $do->delivery_date ?? null,
                'notes' => $do->notes ?? null,
                'created_at' => $do->created_at,
                'sales_order' => [
                    'id' => $do->sales_order_id,
                    'so_number' => $do->so_number,
                    'so_notes' => $do->so_notes,
                    'so_type' => $do->so_type,
                    'requester_name' => $do->requester_name,
                    'requester_id' => $do->requester_id,
                    'customer_name' => $do->customer_name,
                    'customer_id' => $do->customer_id,
                    'product_name' => $do->product_name,
                    'product_id' => $do->product_id,
                    'product_sn_code' => $do->product_sn_code
                ]
            ];
        });

        return response()->json($formatted);
    }

    /**
     * GET /delivery-orders/status/{so_number}
     * Returns all DOs for a given SO number with full status & proof info.
     * Used by the SO detail panel so distribusi can track their shipment.
     */
    public function doStatus($so_number)
    {
        $dos = DB::table('delivery_orders')
            ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('products', 'sales_orders.product_id', '=', 'products.id')
            ->select(
                'delivery_orders.id',
                'delivery_orders.do_number',
                'delivery_orders.qty_ready',
                'delivery_orders.qty_hold',
                'delivery_orders.status',
                'delivery_orders.proof_delivery_path',
                'delivery_orders.proof_arrived_path',
                'delivery_orders.created_at',
                'delivery_orders.updated_at',
                'products.name as product_name'
            )
            ->where('sales_orders.so_number', $so_number)
            ->orderByDesc('delivery_orders.created_at')
            ->get();

        return response()->json($dos);
    }

    public function show($id)
    {
        $do = DB::table('delivery_orders')
            ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('products', 'sales_orders.product_id', '=', 'products.id')
            ->leftJoin('users', 'sales_orders.customer_id', '=', 'users.id')
            ->leftJoin('customer_profiles', 'users.id', '=', 'customer_profiles.user_id')
            ->leftJoin('users as requesters', 'sales_orders.requester_id', '=', 'requesters.id')
            ->select(
                'delivery_orders.*',
                'sales_orders.so_number',
                'sales_orders.type as so_type',
                'sales_orders.notes as so_notes',
                'products.name as product_name',
                'products.sn_code as product_code',
                'products.id as product_id',
                'requesters.name as requester_name',
                'users.name as customer_name',
                'customer_profiles.alamat as requester_address'
            )
            ->where('delivery_orders.id', $id)
            ->first();

        if (!$do) {
            return response()->json(['message' => 'DO tidak ditemukan'], 404);
        }

        return response()->json([
            'id' => $do->id,
            'do_number' => $do->do_number,
            'qty_ready' => $do->qty_ready,
            'status' => $do->status,
            'proof_delivery_path' => $do->proof_delivery_path ?? null,
            'proof_arrived_path' => $do->proof_arrived_path ?? null,
            'created_at' => $do->created_at,
            'sales_order' => [
                'so_number' => $do->so_number,
                'so_type' => $do->so_type,
                'so_notes' => $do->so_notes,
                'requester_name' => $do->requester_name,
                'customer_name' => $do->customer_name,
                'requester_address' => $do->requester_address,
                'product_name' => $do->product_name,
                'product_code' => $do->product_code
            ]
        ]);
    }

    public function showBySo($so_number)
    {
        $dos = DB::table('delivery_orders')
            ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('products', 'sales_orders.product_id', '=', 'products.id')
            ->leftJoin('users', 'sales_orders.customer_id', '=', 'users.id')
            ->leftJoin('customer_profiles', 'users.id', '=', 'customer_profiles.user_id')
            ->leftJoin('users as requesters', 'sales_orders.requester_id', '=', 'requesters.id')
            ->select(
                'delivery_orders.*',
                'sales_orders.so_number',
                'sales_orders.type as so_type',
                'sales_orders.notes as so_notes',
                'products.name as product_name',
                'products.sn_code as product_code',
                'products.id as product_id',
                'requesters.name as requester_name',
                'users.name as customer_name',
                'customer_profiles.alamat as requester_address'
            )
            ->where('sales_orders.so_number', $so_number)
            ->whereIn('delivery_orders.status', ['DRAFT', 'DELIVERING', 'SHIPPED']) // Exclude DELIVERED as it should be in history
            ->get();

        if ($dos->isEmpty()) {
            return response()->json(['message' => 'DO tidak ditemukan untuk SO ini'], 404);
        }

        $firstDo = $dos->first();

        // Gabungkan items
        $items = $dos->map(function ($do) {
            return [
                'kode' => $do->product_code,
                'nama' => $do->product_name,
                'ket' => $do->so_type,
                'qty' => $do->qty_ready,
                'satuan' => 'Pcs',
                'do_number' => $do->do_number
            ];
        });

        // Pakai nomor DO pertama yang ada di DRAFT/DELIVERING/DELIVERED untuk ditaruh di atas
        $do_numbers = $dos->pluck('do_number')->implode(', ');

        return response()->json([
            'so_number' => $firstDo->so_number,
            'do_numbers' => $do_numbers,
            'created_at' => $firstDo->created_at,
            'requester_name' => $firstDo->requester_name,
            'customer_name' => $firstDo->customer_name,
            'requester_address' => $firstDo->requester_address,
            'items' => $items,
            'pesan' => 'PEMBAYARAN DIANGGAP SAH APABILA DANA SUDAH MASUK DI REKENING PT. MAJESTY ENERBION NUSANTARA',
            'memo' => $firstDo->so_notes ?? '-'
        ]);
    }

    public function process(Request $request, $id)
    {
        $do = DB::table('delivery_orders')->where('id', $id)->first();
        if (!$do) {
            return response()->json(['message' => 'DO tidak ditemukan.'], 404);
        }

        if ($do->status !== 'DRAFT') {
            return response()->json(['message' => 'Hanya DO berstatus DRAFT yang bisa diproses.'], 400);
        }

        $request->validate([
            'proof_delivery' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'proof_arrived'  => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'notes'          => 'nullable|string',
            'serial_numbers' => 'nullable|array', // Optional manual serial numbers
            'serial_numbers.*' => 'string'
        ]);

        $proofDeliveryPath = null;
        if ($request->hasFile('proof_delivery')) {
            $proofDeliveryPath = $request->file('proof_delivery')->store('delivery-proofs', 'public');
        }

        $proofArrivedPath = null;
        if ($request->hasFile('proof_arrived')) {
            $proofArrivedPath = $request->file('proof_arrived')->store('arrived-proofs', 'public');
        }

        $error = null;
        DB::transaction(function () use ($do, $request, $proofDeliveryPath, $proofArrivedPath, &$error) {
            // Update DO status
            DB::table('delivery_orders')->where('id', $do->id)->update([
                'status' => 'DELIVERED',
                'updated_at' => now(),
            ]);

            // Deduct stock & create StockOut archive
            if ($do->qty_ready > 0) {
                $so = DB::table('sales_orders')->where('id', $do->sales_order_id)->first();
                if ($so) {
                    $product = \App\Models\Product::find($so->product_id);

                    $qtyToProcess = $do->qty_ready;
                    $itemsToMove = \App\Models\InventoryItem::where('reserved_for_do_id', $do->id)
                        ->where('status', 'RESERVED')
                        ->get();

                    // FALLBACK: For legacy DOs created before the reservation system
                    if ($itemsToMove->isEmpty() && $qtyToProcess > 0) {
                        $itemsToMove = \App\Models\InventoryItem::where('product_id', $so->product_id)
                            ->where('status', 'AVAILABLE')
                            ->orderBy('id', 'asc')
                            ->take($qtyToProcess)
                            ->get();
                    }

                    $actualQty = $itemsToMove->count();
                    $shortage = $qtyToProcess - $actualQty;

                    if ($actualQty > 0) {
                        $prefix = $product->getInvoicePrefix();
                        $startNum = 0; $endNum = 0;
                        $soldDate = now();
                        $warrantyEnd = $soldDate->copy()->addMonths($product->warranty_months);

                        foreach ($itemsToMove as $index => $item) {
                            $parts = explode('-', $item->invoice_number);
                            $num = (int) end($parts);
                            if ($index === 0) $startNum = $num;
                            $endNum = $num;

                            $updateData = [
                                'status' => 'SOLD',
                                'buyer_id' => $so->customer_id,
                                'sold_at' => $soldDate,
                                'warranty_start_date' => $soldDate,
                                'warranty_end_date' => $warrantyEnd,
                            ];

                            if ($request->serial_numbers && isset($request->serial_numbers[$index])) {
                                $updateData['serial_number'] = $request->serial_numbers[$index];
                            }
                            DB::table('inventory_items')->where('id', $item->id)->update(array_merge($updateData, ['reserved_for_do_id' => null]));

                        }

                        // Create archive in StockOut
                        \App\Models\StockOut::create([
                            'product_id' => $so->product_id,
                            'type' => 'REGULAR',
                            'qty' => $actualQty,
                            'buyer_id' => $so->customer_id,
                            'do_number' => $do->do_number,
                            'invoice_prefix' => $prefix,
                            'invoice_start_number' => $startNum,
                            'invoice_end_number' => $endNum,
                            'created_by' => $request->user()->id,
                            'notes' => $request->notes ?? ('DO: ' . $do->do_number),
                        ]);
                    }

                    // Handle shortage: Create Back Order DO
                    if ($shortage > 0) {
                        $coreDo = $do->do_number;
                        if (preg_match('/^(.*?)-P\d+$/i', $coreDo, $matches)) {
                            $coreDo = $matches[1];
                        }
                        // Match existing -BO suffix if any
                        if (preg_match('/^(.*?)-BO(?:-\d+)?$/i', $coreDo, $matches)) {
                            $coreDo = $matches[1];
                        }
                        $boNum = $coreDo . '-BO';

                        DB::table('delivery_orders')->insert([
                            'do_number' => $boNum,
                            'sales_order_id' => $do->sales_order_id,
                            'customer_id' => $do->customer_id,
                            'qty_ready' => 0,
                            'qty_hold' => $shortage,
                            'status' => 'HOLD',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // Sync Sales Order counts
                        DB::table('sales_orders')->where('id', $so->id)->update([
                            'fulfilled_qty' => DB::raw("fulfilled_qty - $shortage"),
                            'hold_qty' => DB::raw("hold_qty + $shortage"),
                        ]);

                        // Adjust current DO qty
                        DB::table('delivery_orders')->where('id', $do->id)->update([
                            'qty_ready' => $actualQty,
                        ]);
                    }

                    // Sync SO Status & Counts
                    \App\Http\Controllers\Api\SalesOrderController::syncStatus($so->id);
                }
            }
        });

        if ($error) {
            return response()->json(['message' => $error], 422);
        }

        // Record Audit Log
        \App\Models\AuditLog::record(
            'updated',
            'Delivery Orders',
            "Memproses Delivery Order #{$do->do_number} → DELIVERED",
            [],
            ['status' => 'DELIVERED'],
            $do->id
        );

        return response()->json(['message' => 'Delivery Order berhasil diproses dan diarsipkan ke Stock Out.']);
    }

    public function reject(Request $request, $id)
    {
        $do = DB::table('delivery_orders')->where('id', $id)->first();
        if (!$do) return response()->json(['message' => 'DO tidak ditemukan.'], 404);

        $request->validate(['notes' => 'required|string']);

        DB::transaction(function () use ($do, $request) {
            // Update DO status to CANCELLED
            $updateData = [
                'status' => 'CANCELLED',
                'updated_at' => now(),
            ];

            // Try to update notes if column exists
            try {
                DB::table('delivery_orders')->where('id', $do->id)->update(array_merge($updateData, ['notes' => $request->notes]));
            } catch (\Exception $e) {
                // Fallback if migration not run yet
                DB::table('delivery_orders')->where('id', $do->id)->update($updateData);
            }

            // RELEASE RESERVED STOCK
            DB::table('inventory_items')->where('reserved_for_do_id', $do->id)->update([
                'status' => 'AVAILABLE',
                'reserved_for_do_id' => null
            ]);

            // Sync SO Status & Counts
            \App\Http\Controllers\Api\SalesOrderController::syncStatus($do->sales_order_id);
        });

        // Record Audit Log
        \App\Models\AuditLog::record(
            'updated',
            'Delivery Orders',
            "Membatalkan Delivery Order #{$do->do_number} (Alasan: {$request->notes})",
            [],
            ['status' => 'CANCELLED', 'notes' => $request->notes, 'restored_qty' => $do->qty_ready],
            $do->id
        );

        return response()->json(['message' => 'Delivery Order berhasil dibatalkan dan stok dikembalikan ke Hold.']);
    }

    public function bulkProcess(Request $request)
    {
        $request->validate([
            'so_number'        => 'required|string',
            'target_do_number' => 'nullable|string', // NEW: Handle grouped by DO Number
            'target_status'    => 'nullable|string',
            'do_id'            => 'nullable|integer',
            'step'             => 'required|in:deliver,arrive,reject,validate-do',
            'notes'            => 'nullable|string',
            'serial_numbers'   => 'nullable|array',
        ]);

        $so_number = $request->so_number;
        $step = $request->step;
        $doId = $request->do_id;
        $targetDoNumber = $request->target_do_number;
        $targetStatus = $request->target_status;

        $salesOrders = DB::table('sales_orders')->where('so_number', $so_number)->get();
        if ($salesOrders->isEmpty()) {
            return response()->json(['message' => 'SO tidak ditemukan.'], 404);
        }

        $soIds = $salesOrders->pluck('id');
        $query = DB::table('delivery_orders')->whereIn('sales_order_id', $soIds);

        if ($doId) {
            $query->where('id', $doId);
        }
        if ($targetDoNumber) {
            $query->where('do_number', $targetDoNumber);
        }
        if ($targetStatus) {
            $query->where('status', $targetStatus);
        }

        $doIdsParam = $request->input('do_ids', []);

        if (!empty($doIdsParam) && $step === 'validate-do') {
            // Use explicit ID list for precise targeting - avoids do_number mismatch issues
            $dos = DB::table('delivery_orders')
                ->whereIn('id', $doIdsParam)
                ->whereIn('sales_order_id', $soIds)
                ->get();
        } else {
            $dos = $query->get();
        }

        if ($dos->isEmpty()) {
            return response()->json(['message' => 'DO tidak ditemukan.'], 404);
        }

        if ($step === 'validate-do') {
            DB::transaction(function () use ($dos) {
                foreach ($dos as $do) {
                    if ($do->status === 'WAITING_APPROVAL') {
                        $newStatus = ($do->qty_ready > 0) ? 'DRAFT' : 'HOLD';
                        $finalDoNumber = $do->do_number;

                        // If this is a BO DO, check if there are still HOLD siblings
                        if (preg_match('/-BO(?:-[A-Z])?$/i', $do->do_number)) {
                            $baseDoNumber = preg_replace('/-BO(?:-[A-Z])?$/i', '', $do->do_number);

                            // Find the current letter of this DO (if any)
                            preg_match('/-BO(?:-([A-Z]))?$/i', $do->do_number, $letterMatch);
                            $currentLetter = $letterMatch[1] ?? '';
                            // Next letter: if current is '' use A, if 'A' use B, etc.
                            $nextApproved  = $currentLetter ? $currentLetter : 'A';
                            $nextWaiting   = chr(ord($nextApproved) + 1); // siblings get the letter after

                            // Expand search to all SO IDs sharing same SO number (multi-product SOs)
                            $allSoIds = DB::table('sales_orders')
                                ->where('so_number', DB::table('sales_orders')->where('id', $do->sales_order_id)->value('so_number'))
                                ->pluck('id');

                            // Get ALL remaining HOLD siblings
                            $siblingHolds = DB::table('delivery_orders')
                                ->whereIn('sales_order_id', $allSoIds)
                                ->where('id', '!=', $do->id)
                                ->where('status', 'HOLD')
                                ->where('do_number', 'LIKE', $baseDoNumber . '-BO%')
                                ->get();

                            if ($siblingHolds->count() > 0) {
                                // This DO gets the current approved letter (-BO-A, -BO-B, etc.)
                                $finalDoNumber = $baseDoNumber . '-BO-' . $nextApproved;
                                DB::table('delivery_orders')->where('id', $do->id)->update([
                                    'do_number' => $finalDoNumber,
                                ]);
                                // ALL remaining siblings get the SAME next letter
                                DB::table('delivery_orders')
                                    ->whereIn('id', $siblingHolds->pluck('id'))
                                    ->update(['do_number' => $baseDoNumber . '-BO-' . $nextWaiting]);
                            }
                        }

                        DB::table('delivery_orders')->where('id', $do->id)->update([
                            'status' => $newStatus,
                            'updated_at' => now(),
                        ]);

                        \App\Http\Controllers\Api\SalesOrderController::syncStatus($do->sales_order_id);

                        \App\Models\AuditLog::record(
                            'updated',
                            'Delivery Orders',
                            "Validasi Operasional: DO #{$finalDoNumber} disetujui -> {$newStatus}",
                            ['status' => 'WAITING_APPROVAL'],
                            ['status' => $newStatus, 'do_number' => $finalDoNumber],
                            $do->id
                        );
                    }
                }
            });
            return response()->json(['message' => 'Delivery Order berhasil divalidasi oleh Operasional!']);
        }

        if ($step === 'deliver') {
            $request->validate([
                'proof_delivery'  => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'invoice_number'  => 'nullable|string|max:100',
                'invoice_proof'   => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'delivery_date'   => 'nullable|date',
                'notes'           => 'nullable|string',
                'serial_numbers'  => 'nullable|array',
            ]);
            $path = $request->file('proof_delivery')->store('delivery-proofs', 'public');
            $invoicePath = null;
            if ($request->hasFile('invoice_proof')) {
                $invoicePath = $request->file('invoice_proof')->store('invoice-proofs', 'public');
            }

            DB::transaction(function () use ($dos, $salesOrders, $path, $request, $invoicePath) {
                foreach ($dos as $do) {
                    if (($do->status === 'DRAFT' || $do->status === 'HOLD' || $do->status === 'DELIVERING' || $do->status === 'SHIPPED') && $do->qty_ready > 0) {
                        $updateData = [
                            'status'            => 'DELIVERED',
                            'proof_delivery_path' => $path,
                            'invoice_number'    => $request->invoice_number ?: null,
                            'invoice_proof_path'=> $invoicePath,
                            'delivery_date'     => $request->input('delivery_date') ?: now()->toDateString(),
                            'updated_at'        => now(),
                        ];
                        if ($request->has('notes')) {
                            $updateData['notes'] = $request->input('notes');
                        }
                        DB::table('delivery_orders')->where('id', $do->id)->update($updateData);

                        if ($do->qty_ready > 0) {
                            $so = $salesOrders->firstWhere('id', $do->sales_order_id);
                            if ($so) {
                                 $product = \App\Models\Product::find($so->product_id);
                                 $qtyToProcess = $do->qty_ready;

                                 $itemsToMove = \App\Models\InventoryItem::where('reserved_for_do_id', $do->id)
                                     ->where('status', 'RESERVED')
                                     ->get();

                                 // FALLBACK: For legacy DOs created before the reservation system
                                 if ($itemsToMove->isEmpty() && $qtyToProcess > 0) {
                                     $itemsToMove = \App\Models\InventoryItem::where('product_id', $so->product_id)
                                         ->where('status', 'AVAILABLE')
                                         ->orderBy('id', 'asc')
                                         ->take($qtyToProcess)
                                         ->get();
                                 }

                                 $actualQty = $itemsToMove->count();
                                 $shortage = $qtyToProcess - $actualQty;

                                 if ($actualQty > 0) {
                                     $snInput = $request->input("serial_numbers.{$do->id}");
                                     $this->processSoldItemsForDo($do, $so, $product, $itemsToMove, $actualQty, $path, $invoicePath, $snInput, $request->user(), $request->input('notes'), $request->invoice_number);
                                  }

                                  if ($shortage > 0) {
                                      $coreDo = $do->do_number;
                                      if (preg_match('/^(.*?)-P\d+$/i', $coreDo, $matches)) {
                                          $coreDo = $matches[1];
                                      }
                                      if (preg_match('/^(.*?)-BO\d*$/i', $coreDo, $matches)) {
                                          $coreDo = $matches[1];
                                      }
                                      $nextBoNum = $coreDo . '-BO';

                                      DB::table('delivery_orders')->insert([
                                          'do_number' => $nextBoNum,
                                          'sales_order_id' => $do->sales_order_id,
                                          'customer_id' => $do->customer_id,
                                          'qty_ready' => 0,
                                          'qty_hold' => $shortage,
                                          'status' => 'HOLD',
                                          'created_at' => now(),
                                          'updated_at' => now(),
                                      ]);

                                      // Sync Sales Order counts
                                      DB::table('sales_orders')->where('id', $so->id)->update([
                                          'fulfilled_qty' => DB::raw("fulfilled_qty - $shortage"),
                                          'hold_qty' => DB::raw("hold_qty + $shortage"),
                                      ]);

                                      // Adjust current DO qty
                                      DB::table('delivery_orders')->where('id', $do->id)->update([
                                          'qty_ready' => $actualQty,
                                      ]);
                                  }

                                 // Sync SO Status & Counts
                                 \App\Http\Controllers\Api\SalesOrderController::syncStatus($so->id);

                                 // Record Audit Log
                                 \App\Models\AuditLog::record(
                                     'updated',
                                     'Delivery Orders',
                                     "Pengiriman selesai langsung (Surat Jalan/Invoice: $actualQty, BO: $shortage) untuk DO #{$do->do_number}",
                                     [],
                                     ['status' => 'DELIVERED', 'actual_qty' => $actualQty, 'bo_qty' => $shortage],
                                     $do->id
                                 );
                            }
                        }
                    }
                }
            });

            return response()->json(['message' => 'Delivery Order berhasil dikirim dan diarsipkan langsung ke Stock Out!']);
        }

        if ($step === 'arrive') {
            $request->validate([
                'proof_arrived' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'delivery_date' => 'nullable|date',
                'notes'         => 'nullable|string',
                'invoice_number'=> 'nullable|string|max:100',
            ]);

            $path = null;
            if ($request->hasFile('proof_arrived')) {
                $path = $request->file('proof_arrived')->store('arrived-proofs', 'public');
            }

            DB::transaction(function () use ($dos, $salesOrders, $request, $path) {
                foreach ($dos as $do) {
                    if (($do->status === 'DELIVERING' || $do->status === 'SHIPPED') && $do->qty_ready > 0) {
                        $updateData = [
                            'status' => 'DELIVERED',
                            'proof_arrived_path' => $path,
                            'updated_at' => now(),
                        ];
                        if ($request->has('invoice_number') && $request->input('invoice_number')) {
                            $updateData['invoice_number'] = $request->input('invoice_number');
                            $do->invoice_number = $request->input('invoice_number');
                        }
                        if ($request->has('delivery_date') && $request->input('delivery_date')) {
                            $updateData['delivery_date'] = $request->input('delivery_date');
                        }
                        if ($request->has('notes')) {
                            $updateData['notes'] = $request->input('notes');
                        }
                        DB::table('delivery_orders')->where('id', $do->id)->update($updateData);

                        if ($do->qty_ready > 0) {
                            $so = $salesOrders->firstWhere('id', $do->sales_order_id);
                            if ($so) {
                                 $product = \App\Models\Product::find($so->product_id);
                                 $qtyToProcess = $do->qty_ready;

                                 $itemsToMove = \App\Models\InventoryItem::where('reserved_for_do_id', $do->id)
                                     ->where('status', 'RESERVED')
                                     ->get();

                                 // FALLBACK: For legacy DOs created before the reservation system
                                 if ($itemsToMove->isEmpty() && $qtyToProcess > 0) {
                                     $itemsToMove = \App\Models\InventoryItem::where('product_id', $so->product_id)
                                         ->where('status', 'AVAILABLE')
                                         ->orderBy('id', 'asc')
                                         ->take($qtyToProcess)
                                         ->get();
                                 }

                                 $actualQty = $itemsToMove->count();
                                 $shortage = $qtyToProcess - $actualQty;

                                 if ($actualQty > 0) {
                                     $snInput = $request->input("serial_numbers.{$do->id}");
                                     $soldDate = now();
                                     $warrantyEnd = $soldDate->copy()->addMonths($product->warranty_months);

                                     foreach ($itemsToMove as $index => $item) {
                                         $updateData = [
                                             'status' => 'SOLD',
                                             'buyer_id' => $so->customer_id,
                                             'sold_at' => $soldDate,
                                             'warranty_start_date' => $soldDate,
                                             'warranty_end_date' => $warrantyEnd,
                                             'invoice_number' => $do->invoice_number ?? '-', // Assign DO invoice
                                         ];

                                         if ($snInput && isset($snInput[$index])) {
                                             $updateData['serial_number'] = $snInput[$index];
                                         }
                                         DB::table('inventory_items')->where('id', $item->id)->update(array_merge($updateData, ['reserved_for_do_id' => null]));
                                     }

                                     $stockOut = \App\Models\StockOut::create([
                                         'product_id' => $so->product_id,
                                         'type' => 'REGULAR',
                                         'qty' => $actualQty,
                                         'buyer_id' => $so->customer_id,
                                         'sold_date' => $soldDate,
                                         'proof_path' => $do->proof_delivery_path,
                                         'photo' => $path,
                                         'invoice_prefix' => null, // Reset prefix
                                         'invoice_start_number' => null,
                                         'invoice_end_number' => null,
                                         'invoice_number_external' => $do->invoice_number, // Single Invoice Number
                                         'do_number' => $do->do_number,
                                         'created_by' => $request->user()->id,
                                         'notes' => $request->notes ?? ('DO: ' . $do->do_number),
                                     ]);

                                      \App\Models\InventoryItem::whereIn('id', $itemsToMove->pluck('id'))->update(['stock_out_id' => $stockOut->id]);
                                 }

                                  if ($shortage > 0) {
                                      $coreDo = $do->do_number;
                                      if (preg_match('/^(.*?)-P\d+$/i', $coreDo, $matches)) {
                                          $coreDo = $matches[1];
                                      }
                                      if (preg_match('/^(.*?)-BO\d*$/i', $coreDo, $matches)) {
                                          $coreDo = $matches[1];
                                      }
                                      $nextBoNum = $coreDo . '-BO';

                                      DB::table('delivery_orders')->insert([
                                          'do_number' => $nextBoNum,
                                          'sales_order_id' => $do->sales_order_id,
                                          'customer_id' => $do->customer_id,
                                          'qty_ready' => 0,
                                          'qty_hold' => $shortage,
                                          'status' => 'HOLD',
                                          'created_at' => now(),
                                          'updated_at' => now(),
                                      ]);

                                      // Sync Sales Order counts
                                      DB::table('sales_orders')->where('id', $so->id)->update([
                                          'fulfilled_qty' => DB::raw("fulfilled_qty - $shortage"),
                                          'hold_qty' => DB::raw("hold_qty + $shortage"),
                                      ]);

                                      // Adjust current DO qty
                                      DB::table('delivery_orders')->where('id', $do->id)->update([
                                          'qty_ready' => $actualQty,
                                      ]);
                                  }

                                 // Sync SO Status & Counts
                                 \App\Http\Controllers\Api\SalesOrderController::syncStatus($so->id);

                                 // Record Audit Log
                                 \App\Models\AuditLog::record(
                                     'updated',
                                     'Delivery Orders',
                                     "Konfirmasi kedatangan (Partial: $actualQty, BO: $shortage) untuk DO #{$do->do_number}",
                                     [],
                                     ['status' => 'DELIVERED', 'actual_qty' => $actualQty, 'bo_qty' => $shortage],
                                     $do->id
                                 );
                            }
                        }
                    }
                }
            });

            return response()->json(['message' => 'Barang diterima. DO selesai dan Faktur dibuat!']);
        }

        if ($step === 'reject') {
            DB::transaction(function () use ($dos, $request) {
                foreach ($dos as $do) {
                    $updateData = [
                        'status' => 'CANCELLED',
                        'updated_at' => now(),
                    ];

                    try {
                        DB::table('delivery_orders')->where('id', $do->id)->update(array_merge($updateData, ['notes' => $request->notes]));
                    } catch (\Exception $e) {
                        DB::table('delivery_orders')->where('id', $do->id)->update($updateData);
                    }

                    // RELEASE RESERVED STOCK
                    DB::table('inventory_items')
                        ->where('reserved_for_do_id', $do->id)
                        ->where('status', 'RESERVED')
                        ->update([
                            'status' => 'AVAILABLE',
                            'reserved_for_do_id' => null,
                            'updated_at' => now(),
                        ]);

                    \App\Http\Controllers\Api\SalesOrderController::syncStatus($do->sales_order_id);

                    // Record Audit Log
                    \App\Models\AuditLog::record(
                        'updated',
                        'Delivery Orders',
                        "Membatalkan DO #{$do->do_number} via Bulk Process (Alasan: {$request->notes})",
                        [],
                        ['status' => 'CANCELLED', 'notes' => $request->notes],
                        $do->id
                    );
                }
            });

            return response()->json(['message' => 'Delivery Order berhasil dibatalkan dan stok dikembalikan ke Hold.']);
        }
    }

    public function allocateStock($id)
    {
        $do = DB::table('delivery_orders')->where('id', $id)->first();
        if (!$do) {
            return response()->json(['message' => 'DO tidak ditemukan'], 404);
        }

        if ($do->status !== 'HOLD') {
            return response()->json(['message' => 'Hanya DO berstatus HOLD yang bisa dialokasikan stoknya.'], 400);
        }

        $so = DB::table('sales_orders')->where('id', $do->sales_order_id)->first();
        if (!$so) {
            return response()->json(['message' => 'SO terkait tidak ditemukan.'], 404);
        }

        // Check available stock
        $availableStock = \App\Models\InventoryItem::where('product_id', $so->product_id)
            ->where('status', 'AVAILABLE')
            ->count();

        if ($availableStock <= 0) {
            return response()->json([
                'message' => 'Stok tidak mencukupi sama sekali untuk produk ini.',
                'available_stock' => $availableStock
            ], 400);
        }

        // PARTIAL ALLOWED: Take whatever is available up to qty_hold
        $canFulfill = min($availableStock, $do->qty_hold);

        // Fulfill HOLD DO and RESERVE STOCK
        DB::transaction(function() use ($do, $so, $id, $canFulfill) {
            $baseDoNumber = preg_replace('/-BO.*$/i', '', $do->do_number);

            $isPartial = $canFulfill < $do->qty_hold;

            if ($isPartial) {
                // Find all existing BO letters to determine next letter
                $existing = DB::table('delivery_orders')
                    ->where('sales_order_id', $do->sales_order_id)
                    ->where('do_number', 'LIKE', $baseDoNumber . '-BO-%')
                    ->pluck('do_number');

                $maxLetter = '';
                foreach ($existing as $exNum) {
                    if (preg_match('/-BO-([A-Z])$/i', $exNum, $matches)) {
                        if ($matches[1] > $maxLetter) $maxLetter = $matches[1];
                    }
                }

                $nextLetterA = $maxLetter ? chr(ord($maxLetter) + 1) : 'A';
                $nextLetterB = chr(ord($nextLetterA) + 1);

                $newDoNumber = $baseDoNumber . '-BO-' . $nextLetterA;
                $remainingDoNumber = $baseDoNumber . '-BO-' . $nextLetterB;

                // 1. Create a NEW DO for the part that is READY
                $newDoId = DB::table('delivery_orders')->insertGetId([
                    'do_number' => $newDoNumber,
                    'sales_order_id' => $do->sales_order_id,
                    'customer_id' => $do->customer_id,
                    'qty_ready' => $canFulfill,
                    'qty_hold' => 0,
                    'status' => 'WAITING_APPROVAL',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // 2. Update the original HOLD DO (Subtract allocated amount and rename)
                DB::table('delivery_orders')->where('id', $id)->update([
                    'do_number' => $remainingDoNumber,
                    'qty_hold' => $do->qty_hold - $canFulfill,
                    'updated_at' => now(),
                ]);
            } else {
                $newDoId = $id;
                // Full fulfillment, just update status and qty
                DB::table('delivery_orders')->where('id', $id)->update([
                    'qty_ready' => $canFulfill,
                    'qty_hold' => 0,
                    'status' => 'WAITING_APPROVAL',
                    'updated_at' => now(),
                ]);
            }

            // 4. RESERVE STOCK (Postgres Compatible)
            $itemIds = \App\Models\InventoryItem::where('product_id', $so->product_id)
                ->where('status', 'AVAILABLE')
                ->orderBy('id')
                ->limit($canFulfill)
                ->pluck('id');

            \App\Models\InventoryItem::whereIn('id', $itemIds)->update([
                'status' => 'RESERVED',
                'reserved_for_do_id' => $newDoId
            ]);
        });

        // Sync SO Status & Counts
        \App\Http\Controllers\Api\SalesOrderController::syncStatus($do->sales_order_id);

        return response()->json(['message' => 'Stok berhasil dialokasikan! Status berubah menjadi Siap Dikirim (DRAFT).']);
    }

    public function approveDO($id)
    {
        $do = DB::table('delivery_orders')->where('id', $id)->first();
        if (!$do) return response()->json(['message' => 'DO tidak ditemukan'], 404);

        if ($do->status !== 'WAITING_APPROVAL') {
            return response()->json(['message' => 'DO ini sudah diproses.'], 400);
        }

        // Determine if it should be DRAFT or HOLD based on qty_ready
        $newStatus = ($do->qty_ready > 0) ? 'DRAFT' : 'HOLD';

        DB::transaction(function() use ($do, $id, $newStatus) {
            $finalDoNumber = $do->do_number;

            // If this is a BO DO, check if there are still HOLD siblings
            if (preg_match('/-BO(?:-[A-Z])?$/i', $do->do_number)) {
                $baseDoNumber = preg_replace('/-BO(?:-[A-Z])?$/i', '', $do->do_number);

                // Determine the letter progression
                preg_match('/-BO(?:-([A-Z]))?$/i', $do->do_number, $letterMatch);
                $currentLetter = $letterMatch[1] ?? '';
                $nextApproved  = $currentLetter ? $currentLetter : 'A';
                $nextWaiting   = chr(ord($nextApproved) + 1);

                $soNumber = DB::table('sales_orders')->where('id', $do->sales_order_id)->value('so_number');
                $allSoIds = DB::table('sales_orders')->where('so_number', $soNumber)->pluck('id');

                // Get ALL remaining HOLD siblings
                $siblingHolds = DB::table('delivery_orders')
                    ->whereIn('sales_order_id', $allSoIds)
                    ->where('id', '!=', $id)
                    ->where('status', 'HOLD')
                    ->where('do_number', 'LIKE', $baseDoNumber . '-BO%')
                    ->get();

                if ($siblingHolds->count() > 0) {
                    // This DO gets the approved letter
                    $finalDoNumber = $baseDoNumber . '-BO-' . $nextApproved;
                    DB::table('delivery_orders')->where('id', $id)->update([
                        'do_number' => $finalDoNumber,
                    ]);
                    // ALL remaining siblings get the SAME next letter
                    DB::table('delivery_orders')
                        ->whereIn('id', $siblingHolds->pluck('id'))
                        ->update(['do_number' => $baseDoNumber . '-BO-' . $nextWaiting]);
                }
                // else: no siblings → keep plain -BO name
            }

            DB::table('delivery_orders')->where('id', $id)->update([
                'status' => $newStatus,
                'updated_at' => now(),
            ]);

            \App\Http\Controllers\Api\SalesOrderController::syncStatus($do->sales_order_id);

            \App\Models\AuditLog::record(
                'updated',
                'Delivery Orders',
                "Validasi Operasional: DO #{$finalDoNumber} disetujui -> {$newStatus}",
                ['status' => 'WAITING_APPROVAL'],
                ['status' => $newStatus, 'do_number' => $finalDoNumber],
                $do->id
            );
        });

        return response()->json(['message' => 'Delivery Order berhasil disetujui!']);
    }

    public function getBackorderSummary(Request $request)
    {
        $customerId = $request->query('customer_id');

        $query = DB::table('delivery_orders')
            ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_orders.product_id', '=', 'products.id')
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                DB::raw('SUM(delivery_orders.qty_hold) as total_hold'),
                DB::raw('COUNT(delivery_orders.id) as do_count')
            )
            ->where('delivery_orders.status', 'HOLD');

        if ($customerId) {
            $query->where('delivery_orders.customer_id', $customerId);
        }

        $summary = $query->groupBy('products.id', 'products.name')->get();

        $formatted = $summary->map(function ($item) use ($customerId) {
            $available = DB::table('inventory_items')
                ->where('product_id', $item->product_id)
                ->where('status', 'AVAILABLE')
                ->count();

            // FIFO check: How many DOs can we fulfill with current stock?
            $dosQuery = DB::table('delivery_orders')
                ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
                ->where('delivery_orders.status', 'HOLD')
                ->where('sales_orders.product_id', $item->product_id);

            if ($customerId) {
                $dosQuery->where('delivery_orders.customer_id', $customerId);
            }

            $dos = $dosQuery->orderBy('delivery_orders.created_at', 'asc')
                ->select('delivery_orders.id', 'delivery_orders.qty_hold', 'delivery_orders.do_number')
                ->get();

            $canFulfill = 0;
            $tempStock = $available;
            $readyDoIds = [];

            foreach ($dos as $do) {
                if ($tempStock >= $do->qty_hold) {
                    $canFulfill += $do->qty_hold;
                    $tempStock -= $do->qty_hold;
                    $readyDoIds[] = $do->id;
                } else {
                    break;
                }
            }

            return [
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'total_hold' => (int) $item->total_hold,
                'available_stock' => $available,
                'can_fulfill_qty' => $canFulfill,
                'ready_do_count' => count($readyDoIds),
                'ready_do_ids' => $readyDoIds
            ];
        });

        return response()->json($formatted);
    }

    public function allocateStockFifo(Request $request)
    {
        $productIds = $request->input('product_ids', []);
        if (empty($productIds)) {
            return response()->json(['message' => 'Pilih produk yang ingin dialokasikan.'], 400);
        }

        $allocatedCount = 0;

        DB::transaction(function () use ($productIds, &$allocatedCount) {
            foreach ($productIds as $pid) {
                $available = DB::table('inventory_items')
                    ->where('product_id', $pid)
                    ->where('status', 'AVAILABLE')
                    ->count();

                $dos = DB::table('delivery_orders')
                    ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
                    ->where('delivery_orders.status', 'HOLD')
                    ->where('sales_orders.product_id', $pid)
                    ->orderBy('delivery_orders.created_at', 'asc')
                    ->select('delivery_orders.id', 'delivery_orders.qty_hold', 'delivery_orders.sales_order_id')
                    ->get();

                foreach ($dos as $do) {
                    if ($available <= 0) break;

                    $canFulfill = min($available, $do->qty_hold);

                    // 1. Create a NEW DO for the part that is READY
                    $uniqueSuffix = '-P' . now()->format('is');
                    $newDoId = DB::table('delivery_orders')->insertGetId([
                        'do_number' => $do->do_number . $uniqueSuffix,
                        'sales_order_id' => $do->sales_order_id,
                        'customer_id' => $do->customer_id,
                        'qty_ready' => $canFulfill,
                        'qty_hold' => 0,
                        'status' => 'WAITING_APPROVAL',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    // 2. Update the original HOLD DO (Subtract allocated amount)
                    DB::table('delivery_orders')->where('id', $do->id)->update([
                        'qty_hold' => $do->qty_hold - $canFulfill,
                        'updated_at' => now(),
                    ]);

                    // 3. If original DO is now empty (0 hold), delete it
                    $check = DB::table('delivery_orders')->where('id', $do->id)->first();
                    if ($check && $check->qty_ready == 0 && $check->qty_hold == 0) {
                        DB::table('delivery_orders')->where('id', $do->id)->delete();
                    }

                    // 4. RESERVE STOCK (Postgres Compatible)
                    $itemIds = \App\Models\InventoryItem::where('product_id', $pid)
                        ->where('status', 'AVAILABLE')
                        ->orderBy('id')
                        ->limit($canFulfill)
                        ->pluck('id');

                    \App\Models\InventoryItem::whereIn('id', $itemIds)->update([
                        'status' => 'RESERVED',
                        'reserved_for_do_id' => $newDoId
                    ]);

                    \App\Http\Controllers\Api\SalesOrderController::syncStatus($do->sales_order_id);
                    $available -= $canFulfill;
                    $allocatedCount++;
                }
            }
        });

        return response()->json([
            'message' => "Berhasil mengalokasikan $allocatedCount Delivery Order sesuai urutan FIFO.",
            'allocated_count' => $allocatedCount
        ]);
    }

    /**
     * Hard delete a single Delivery Order (Superadmin / Developer only).
     * Reverses all reserved/sold stock back to AVAILABLE.
     * DELETE /delivery-orders/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (!in_array(strtolower($user->role), ['superadmin', 'developer'])) {
            return response()->json(['message' => 'Hanya Superadmin dan Developer yang bisa menghapus DO.'], 403);
        }

        $do = DB::table('delivery_orders')->where('id', $id)->first();
        if (!$do) {
            return response()->json(['message' => 'DO tidak ditemukan.'], 404);
        }

        $doNumber = $do->do_number;
        $soId     = $do->sales_order_id;

        // Collect ALL sales_order_ids that share the same so_number (multi-product SO)
        $soNumber = $do->do_number;
        // Derive SO number from DO number: DO-20260521-0011-BO-A → SO-20260521-0011
        $baseDoNum = preg_replace('/-P\d+$/i', '', $soNumber);    // strip -P1, -P2
        $baseSoNum = preg_replace('/^DO-/', 'SO-', $baseDoNum);    // DO- → SO-
        $baseSoNum = preg_replace('/-BO(?:-[A-Z])?$/i', '', $baseSoNum); // strip -BO or -BO-A

        $allRelatedSoIds = DB::table('sales_orders')
            ->where(function($q) use ($baseSoNum, $soId) {
                $q->where('so_number', $baseSoNum)
                  ->orWhere('so_number', 'LIKE', $baseSoNum . '-BO%');
            })
            ->pluck('id')
            ->toArray();
        if (!in_array($soId, $allRelatedSoIds) && $soId) {
            $allRelatedSoIds[] = $soId;
        }

        DB::transaction(function () use ($do, $id) {
            // 1. Release RESERVED items
            \App\Models\InventoryItem::where('reserved_for_do_id', $id)
                ->where('status', 'RESERVED')
                ->update([
                    'status' => 'AVAILABLE',
                    'reserved_for_do_id' => null,
                ]);

            // 2. If DO was DELIVERED: reverse SOLD items back to AVAILABLE
            if ($do->status === 'DELIVERED') {
                $stockOut = \App\Models\StockOut::where('do_number', $do->do_number)->first();
                if ($stockOut) {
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

                    $stockOut->delete();
                }
            }

            // 3. Hard delete the DO
            DB::table('delivery_orders')->where('id', $do->id)->delete();
        });

        // 4. Sync ALL related SO statuses (recalculate qty from remaining DOs in DB)
        foreach ($allRelatedSoIds as $relatedSoId) {
            \App\Http\Controllers\Api\SalesOrderController::syncStatus($relatedSoId);
        }

        // 5. Log to Delivery Orders audit
        \App\Models\AuditLog::record(
            'deleted',
            'Delivery Orders',
            "Menghapus Delivery Order #{$doNumber} — stok dikembalikan ke AVAILABLE.",
            (array) $do,
            [],
            $id
        );

        // 6. Log to Sales Orders audit so SO history is traceable
        if ($soId) {
            \App\Models\AuditLog::record(
                'updated',
                'Sales Orders',
                "DO #{$doNumber} dihapus. Status SO disinkronkan ulang (qty ready & hold dihitung ulang dari data pengiriman yang tersisa).",
                ['do_number' => $doNumber, 'do_id' => $id, 'so_id' => $soId],
                [],
                $soId
            );
        }

        return response()->json(['message' => "Delivery Order #{$doNumber} berhasil dihapus. Stok telah dikembalikan."]);
    }


    public function generateFromSO(Request $request)
    {
        $request->validate([
            'so_number' => 'required|string',
            'items' => 'required|array',
            'items.*.sales_order_id' => 'required|integer|exists:sales_orders,id',
            'items.*.qty' => 'required|integer|min:1',
            'delivery_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $soNumber = $request->so_number;
        $items = $request->items;
        $deliveryDate = $request->delivery_date;
        $notes = $request->notes;

        $createdCount = 0;

        DB::transaction(function() use ($soNumber, $items, $deliveryDate, $notes, &$createdCount) {
            // Find existing DOs (including cancelled ones to avoid unique constraint violations)
            $existingDOs = DB::table('delivery_orders')
                ->where('do_number', 'LIKE', 'DO-' . substr($soNumber, 3) . '%')
                ->select('do_number')
                ->distinct()
                ->get();

            // Extract unique core DO numbers (non-BO, non-P)
            $existingCores = [];
            foreach ($existingDOs as $edo) {
                $core = $edo->do_number;
                if (preg_match('/^(.*?)-P\d+$/i', $core, $matches)) {
                    $core = $matches[1];
                }
                if (preg_match('/^(.*?)-BO\d*$/i', $core, $matches)) {
                    $core = $matches[1];
                }
                if (!in_array($core, $existingCores)) {
                    $existingCores[] = $core;
                }
            }

            // Determine core DO number for this transaction
            if (empty($existingCores)) {
                // First DO generation process: check if it's full or partial
                $totalRemaining = 0;
                $allSoItems = DB::table('sales_orders')->where('so_number', $soNumber)->get();
                foreach ($allSoItems as $soItem) {
                    $totalRemaining += max(0, $soItem->qty - $soItem->fulfilled_qty - $soItem->hold_qty);
                }

                $totalRequested = 0;
                foreach ($items as $item) {
                    $totalRequested += $item['qty'];
                }

                if ($totalRequested >= $totalRemaining && count($items) === 1) {
                    // Full generation & only 1 item: use base DO number DO-XXXXXXX
                    $coreDoNumber = 'DO-' . substr($soNumber, 3);
                } else {
                    // Partial generation OR multiple items: use suffix -A
                    $coreDoNumber = 'DO-' . substr($soNumber, 3) . '-A';
                }
            } else {
                // Subsequent generation process: use next available letter suffix sequential
                $letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
                $usedLetters = [];
                foreach ($existingCores as $core) {
                    if (preg_match('/-([A-Z])$/', $core, $matches)) {
                        $usedLetters[] = $matches[1];
                    }
                }

                $nextLetter = 'A';
                foreach ($letters as $letter) {
                    if (!in_array($letter, $usedLetters)) {
                        $nextLetter = $letter;
                        break;
                    }
                }
                $coreDoNumber = 'DO-' . substr($soNumber, 3) . '-' . $nextLetter;
            }

            foreach ($items as $item) {
                $so = \App\Models\SalesOrder::find($item['sales_order_id']);
                if (!$so || $so->so_number !== $soNumber) continue;

                $remainingQty = $so->qty - $so->fulfilled_qty - $so->hold_qty;
                $generateQty = min($item['qty'], $remainingQty);
                if ($generateQty <= 0) continue;

                $this->processDeliveryOrderCustomQty($so, $generateQty, $deliveryDate, $notes, $coreDoNumber);
                $createdCount++;
            }
        });

        if ($createdCount === 0) {
            return response()->json(['message' => 'Tidak ada DO yang berhasil dibuat (mungkin qty sudah terpenuhi).'], 400);
        }

        return response()->json(['message' => "$createdCount item Delivery Order berhasil digenerate."]);
    }

    private function makeUniqueDoNumber($doNumber)
    {
        // 1. If it's a backorder (ends with -BO), always try appending -A, -B, -C etc.
        $letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];

        if (str_ends_with($doNumber, '-BO')) {
            foreach ($letters as $letter) {
                $candidate = $doNumber . '-' . $letter;
                if (!DB::table('delivery_orders')->where('do_number', $candidate)->exists()) {
                    return $candidate;
                }
            }
        }

        // 2. If it does not exist in the database, return as is
        if (!DB::table('delivery_orders')->where('do_number', $doNumber)->exists()) {
            return $doNumber;
        }

        // 3. If it ends with a letter suffix (e.g. -A), advance it to -B, -C, etc.
        if (preg_match('/-([A-Z])$/', $doNumber, $matches)) {
            $base = substr($doNumber, 0, -2);
            $currentLetter = $matches[1];
            $startIndex = array_search($currentLetter, $letters);
            if ($startIndex !== false) {
                for ($i = $startIndex + 1; $i < count($letters); $i++) {
                    $candidate = $base . '-' . $letters[$i];
                    if (!DB::table('delivery_orders')->where('do_number', $candidate)->exists()) {
                        return $candidate;
                    }
                }
            }
        }

        // 4. Otherwise, append -A, -B, etc.
        foreach ($letters as $letter) {
            $candidate = $doNumber . '-' . $letter;
            if (!DB::table('delivery_orders')->where('do_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        // Fallback to timestamp if we run out of letters
        return $doNumber . '-' . now()->format('is');
    }

    private function processDeliveryOrderCustomQty($so, $qtyToGenerate, $deliveryDate = null, $notes = null, $coreDoNumber)
    {
        $availableStock = \App\Models\InventoryItem::where('product_id', $so->product_id)
                            ->where('status', 'AVAILABLE')
                            ->count();

        if ($availableStock >= $qtyToGenerate) {
            $doNumberToUse = $this->makeUniqueDoNumber($coreDoNumber);
            $doId = DB::table('delivery_orders')->insertGetId([
                'do_number' => $doNumberToUse,
                'sales_order_id' => $so->id,
                'customer_id' => $so->customer_id,
                'qty_ready' => $qtyToGenerate,
                'qty_hold' => 0,
                'status' => 'WAITING_APPROVAL',
                'delivery_date' => $deliveryDate,
                'notes' => $notes,
                'created_at' => $so->created_at ?: now(),
                'updated_at' => $so->created_at ?: now(),
            ]);

            $itemIds = \App\Models\InventoryItem::where('product_id', $so->product_id)
                ->where('status', 'AVAILABLE')
                ->orderBy('id')
                ->limit($qtyToGenerate)
                ->pluck('id');

            \App\Models\InventoryItem::whereIn('id', $itemIds)->update([
                'status' => 'RESERVED',
                'reserved_for_do_id' => $doId
            ]);

            $so->update(['fulfilled_qty' => $so->fulfilled_qty + $qtyToGenerate]);
        } else {
            $qtyReady = $availableStock;
            $qtyHold = $qtyToGenerate - $availableStock;

            if ($qtyReady > 0) {
                $doNumberToUse = $this->makeUniqueDoNumber($coreDoNumber);
                $doId = DB::table('delivery_orders')->insertGetId([
                    'do_number' => $doNumberToUse,
                    'sales_order_id' => $so->id,
                    'customer_id' => $so->customer_id,
                    'qty_ready' => $qtyReady,
                    'qty_hold' => 0,
                    'status' => 'WAITING_APPROVAL',
                    'delivery_date' => $deliveryDate,
                    'notes' => $notes,
                    'created_at' => $so->created_at ?: now(),
                    'updated_at' => $so->created_at ?: now(),
                ]);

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
                $boNum = $this->makeUniqueDoNumber($coreDoNumber . '-BO');

                DB::table('delivery_orders')->insert([
                    'do_number' => $boNum,
                    'sales_order_id' => $so->id,
                    'customer_id' => $so->customer_id,
                    'qty_ready' => 0,
                    'qty_hold' => $qtyHold,
                    'status' => 'WAITING_APPROVAL',
                    'delivery_date' => $deliveryDate,
                    'notes' => $notes,
                    'created_at' => $so->created_at ?: now(),
                    'updated_at' => $so->created_at ?: now(),
                ]);
            }

            $so->update([
                'fulfilled_qty' => $so->fulfilled_qty + $qtyReady,
                'hold_qty' => $so->hold_qty + $qtyHold
            ]);
        }
    }

    /**
     * Helper: Handle SOLD transition for items in a DO, with claim-replacement awareness.
     * If the SO number matches a claim (CLM-xxx), it:
     *   - Inherits warranty dates from the original claimed battery
     *   - Marks the original battery PENDING_SCRAP
     *   - Updates the claim status to PENDING_SCRAP_SETTLEMENT (or COMPLETED)
     *   - Records StockOut with type=CLAIM
     * Otherwise behaves as a regular REGULAR StockOut.
     */
    private function processSoldItemsForDo($do, $so, $product, $itemsToMove, $actualQty, $path, $invoicePath, $snInput, $requestUser, $requestNotes, $requestInvoiceNumber)
    {
        $soldDate = now();

        $baseClaimNumber = $so->so_number;
        $claims = \App\Models\Claim::where(function($q) use ($baseClaimNumber) {
            $q->where('claim_number', $baseClaimNumber)
              ->orWhere('claim_number', 'LIKE', $baseClaimNumber . '-%');
        })->whereIn('status', ['APPROVED', 'DO_IN_PROGRESS'])->get();

        $processedClaimIds = [];
        $lastSerialNumber = null;

        foreach ($itemsToMove as $index => $item) {
            $claim = $claims->first(function($c) use ($item, $processedClaimIds) {
                return $c->product_id === $item->product_id && !in_array($c->id, $processedClaimIds);
            });
            $oldItem = $claim ? $claim->inventoryItem : null;
            if ($claim) {
                $processedClaimIds[] = $claim->id;
            }

            $warrantyStart = ($claim && $oldItem && $oldItem->warranty_start_date)
                ? $oldItem->warranty_start_date
                : $soldDate;
            $warrantyEnd = ($claim && $oldItem && $oldItem->warranty_end_date)
                ? $oldItem->warranty_end_date
                : $soldDate->copy()->addMonths($product->warranty_months);

            $invoiceNumber = $requestInvoiceNumber ?: ($oldItem ? $oldItem->invoice_number : '-');

            $itemUpdate = [
                'status'              => 'SOLD',
                'buyer_id'            => $so->customer_id,
                'sold_at'             => $soldDate,
                'warranty_start_date' => $warrantyStart,
                'warranty_end_date'   => $warrantyEnd,
                'invoice_number'      => $invoiceNumber,
            ];

            if ($snInput && isset($snInput[$index])) {
                $itemUpdate['serial_number'] = $snInput[$index];
            } else {
                $itemUpdate['serial_number'] = $item->serial_number;
            }
            $lastSerialNumber = $itemUpdate['serial_number'];

            DB::table('inventory_items')
                ->where('id', $item->id)
                ->update(array_merge($itemUpdate, ['reserved_for_do_id' => null]));

            if ($claim && $oldItem) {
                if ($oldItem->status !== 'SCRAP') {
                    DB::table('inventory_items')
                        ->where('id', $oldItem->id)
                        ->update([
                            'status'              => 'PENDING_SCRAP',
                            'warranty_start_date' => null,
                            'warranty_end_date'   => null,
                            'notes'               => 'Baterai claim (Garansi dialokasikan ke unit pengganti SN: ' . $itemUpdate['serial_number'] . ')',
                        ]);
                }
                $newClaimStatus = ($oldItem->status === 'SCRAP') ? 'COMPLETED' : 'PENDING_SCRAP_SETTLEMENT';
                $claim->update([
                    'status'              => $newClaimStatus,
                    'replacement_item_id' => $item->id,
                    'completed_at'        => ($newClaimStatus === 'COMPLETED') ? now() : null,
                ]);
            }
        }

        $stockOutType  = $claims->isNotEmpty() ? 'CLAIM' : 'REGULAR';
        $stockOutNotes = $requestNotes ?? ($claims->isNotEmpty()
            ? 'CLAIM: ' . $baseClaimNumber . ' | Penggantian unit garansi'
            : 'DO: ' . $do->do_number);

        $stockOut = \App\Models\StockOut::create([
            'product_id'               => $so->product_id,
            'type'                     => $stockOutType,
            'qty'                      => $actualQty,
            'buyer_id'                 => $so->customer_id,
            'sold_date'                => $soldDate,
            'proof_path'               => $path,
            'invoice_proof_path'       => $invoicePath,
            'photo'                    => null,
            'invoice_prefix'           => null,
            'invoice_start_number'     => null,
            'invoice_end_number'       => null,
            'invoice_number_external'  => ($invoiceNumber !== '-') ? $invoiceNumber : null,
            'do_number'                => $do->do_number,
            'created_by'               => $requestUser->id,
            'notes'                    => $stockOutNotes,
        ]);

        \App\Models\InventoryItem::whereIn('id', $itemsToMove->pluck('id'))
            ->update(['stock_out_id' => $stockOut->id]);
    }


}
