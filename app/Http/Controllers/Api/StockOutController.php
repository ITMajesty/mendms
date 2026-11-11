<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\StockOut;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockOutController extends Controller
{
    public function index(Request $request)
    {
        $query = StockOut::with(['product', 'buyer', 'creator']);

        if ($request->has('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $paginator = $query->latest()->paginate($request->get('per_page', 10000));

        // Check for SN completion for each stock out
        $paginator->getCollection()->transform(function($so) {

        $itemsQuery = \App\Models\InventoryItem::where('stock_out_id', $so->id);
            if ((clone $itemsQuery)->count() === 0) {
                if ($so->invoice_number_external) {
                    $itemsQuery = \App\Models\InventoryItem::where('product_id', $so->product_id)
                        ->where('invoice_number', $so->invoice_number_external);
                } else {
                    $itemsQuery = \App\Models\InventoryItem::where('product_id', $so->product_id)
                        ->where('invoice_number', 'LIKE', $so->invoice_prefix . '-%')
                        ->whereRaw("CAST(regexp_replace(invoice_number, '^.*-', '') AS INTEGER) BETWEEN ? AND ?", [
                            $so->invoice_start_number,
                            $so->invoice_end_number
                        ]);
                }
            }

            $totalCount = (clone $itemsQuery)->count();
            $completedCount = (clone $itemsQuery)->where(function($q) {
                $q->whereNotNull('serial_number')
                  ->where('serial_number', '!=', '')
                  ->where('serial_number', '!=', '-')
                  ->whereRaw('LOWER(serial_number) NOT LIKE ?', ['%dummy%']);
            })->count();

            // Mark whether any linked unit was returned, so the UI can show a badge
            // without changing the Stock Out's completeness/history.
            $returnedCount = \App\Models\InventoryItem::where('stock_out_id', $so->id)
                ->where('is_returned', true)
                ->count();

            $so->sn_total_count = $totalCount;
            $so->sn_completed_count = $completedCount;
            $so->is_sn_completed = ($totalCount > 0 && $totalCount === $completedCount);
            $so->returned_count = $returnedCount;
            $so->has_returned = $returnedCount > 0;

            return $so;
        });

        return response()->json($paginator);
    }

    public function show($id)
    {
        $stockOut = StockOut::with(['product', 'buyer.customerProfile'])->findOrFail($id);
        return response()->json($stockOut);
    }

    public function getItems($id)
    {
        $stockOut = StockOut::findOrFail($id);

        $items = InventoryItem::where('stock_out_id', $stockOut->id)->get();

        if ($items->isEmpty()) {
            if ($stockOut->invoice_number_external) {
                $items = InventoryItem::where('product_id', $stockOut->product_id)
                    ->where('invoice_number', $stockOut->invoice_number_external)
                    ->get();
            } else {
                $items = InventoryItem::where('product_id', $stockOut->product_id)
                    ->where('invoice_number', 'LIKE', $stockOut->invoice_prefix . '-%')
                    ->whereRaw("CAST(regexp_replace(invoice_number, '^.*-', '') AS INTEGER) BETWEEN ? AND ?", [
                        $stockOut->invoice_start_number,
                        $stockOut->invoice_end_number
                    ])
                    ->get();
            }
        }

        // Attach return badge info per item for the detail view
        $items->each(function ($it) {
            $it->is_returned = (bool) $it->is_returned;
        });

        return response()->json($items);
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id'      => 'required_without:sales_order_id|exists:products,id',
            'sales_order_id'  => 'nullable|exists:sales_orders,id',
            'qty'             => 'required|integer|min:1',
            'buyer_id'        => 'required_without:sales_order_id|exists:users,id',
            'sold_date'       => 'required|date',
            'proof'           => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'photo'           => 'nullable|image|max:2048',
            'notes'           => 'nullable|string',
        ]);

        // If linked to SO, derive product + buyer from it
        $so = null;
        if ($request->sales_order_id) {
            $so = \App\Models\SalesOrder::with(['product', 'requester'])->findOrFail($request->sales_order_id);
            if ($so->status !== 'APPROVED') {
                return response()->json(['message' => 'SO harus berstatus APPROVED untuk diproses.'], 422);
            }
            $product = $so->product;
            $buyerId = $so->requester_id;
        } else {
            $product = Product::findOrFail($request->product_id);
            $buyerId = $request->buyer_id;
        }

        // Check available stock
        $available = $product->availableStock();
        if ($available < $request->qty) {
            return response()->json([
                'message' => "Stok tidak cukup. Tersedia: {$available}, diminta: {$request->qty}",
            ], 422);
        }

        $proofPath = null;
        if ($request->hasFile('proof')) {
            $proofPath = $request->file('proof')->store('stock-out-proofs', 'public');
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('stock-out-photos', 'public');
        }

        $invoices = [];

        DB::transaction(function () use ($request, $product, $proofPath, $photoPath, &$invoices, $buyerId, $so) {
            $soldDate = Carbon::parse($request->sold_date);
            $warrantyEnd = $soldDate->copy()->addMonths($product->warranty_months);

            // Get available items
            $items = InventoryItem::where('product_id', $product->id)
                ->where('status', 'AVAILABLE')
                ->orderBy('id')
                ->limit($request->qty)
                ->get();

            $prefix = $product->getInvoicePrefix();
            $startNum = 0;
            $endNum = 0;

            foreach ($items as $index => $item) {
                /** @var \App\Models\InventoryItem $item */
                $parts = explode('-', $item->invoice_number);
                $num = (int) end($parts);
                if ($index === 0) $startNum = $num;
                $endNum = $num;

                $item->update([
                    'status'              => 'SOLD',
                    'buyer_id'            => $buyerId,
                    'sold_at'             => $soldDate,
                    'warranty_start_date' => $soldDate,
                    'warranty_end_date'   => $warrantyEnd,
                ]);

                $invoices[] = $item->invoice_number;
            }

            StockOut::create([
                'product_id'           => $product->id,
                'type'                 => 'REGULAR',
                'qty'                  => $request->qty,
                'buyer_id'             => $buyerId,
                'sold_date'            => $soldDate,
                'proof_path'           => $proofPath,
                'photo'                => $photoPath,
                'invoice_prefix'       => $prefix,
                'invoice_start_number' => $startNum,
                'invoice_end_number'   => $endNum,
                'created_by'           => $request->user()->id,
                'notes'                => $request->notes,
            ]);

            // Mark SO as COMPLETED if linked
            if ($so) {
                $so->update(['status' => 'COMPLETED']);
                // Update Delivery Order status to DELIVERED
                DB::table('delivery_orders')
                    ->where('sales_order_id', $so->id)
                    ->where('status', 'DRAFT')
                    ->update(['status' => 'DELIVERED', 'updated_at' => now()]);
            }

            // Record Audit Log
            \App\Models\AuditLog::record(
                'created',
                'Stock Out',
                "Pengeluaran Stok: {$request->qty} Unit {$product->name} (Penjualan/Faktur)",
                [],
                ['product_id' => $product->id, 'qty' => $request->qty, 'buyer_id' => $buyerId],
                $product->id
            );
        });

        return response()->json([
            'message' => "{$request->qty} unit berhasil dijual.",
            'invoices' => $invoices,
        ], 201);
    }
    public function update(Request $request, StockOut $stockOut)
    {
        $user = $request->user();
        if (!in_array(strtolower($user->role), ['superadmin', 'developer'])) {
            return response()->json(['message' => 'Hanya Superadmin dan Developer yang dapat mengubah data Stock Out.'], 403);
        }

        $oldValues = $stockOut->toArray();
        $request->validate([
            'qty'         => 'sometimes|integer|min:1',
            'sold_date'   => 'sometimes|date',
            'notes'       => 'nullable|string',
            'edit_reason' => 'required|string|max:255',
            'photo'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'proof'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        $dataToUpdate = [
            'qty' => $request->input('qty', $stockOut->qty),
            'sold_date' => $request->input('sold_date', $stockOut->sold_date),
            'notes' => $request->input('notes', $stockOut->notes),
        ];

        if ($request->hasFile('photo')) {
            $dataToUpdate['photo'] = $request->file('photo')->store('stock-out-photos', 'public');
        }

        if ($request->hasFile('proof')) {
            $dataToUpdate['proof_path'] = $request->file('proof')->store('stock-out-proofs', 'public');
        }

        $stockOut->update($dataToUpdate);

        // Record Audit Log
        \App\Models\AuditLog::record(
            'updated',
            'Stock Out',
            "Mengubah data Stock Out #{$stockOut->id} untuk produk {$stockOut->product?->name} (Alasan: {$request->edit_reason})",
            $oldValues,
            $stockOut->fresh()->toArray(),
            $stockOut->id
        );

        return response()->json($stockOut);
    }

    /**
     * Edit the external invoice number on a Stock Out record.
     * PUT /stock-outs/{id}/invoice
     */
    public function updateInvoiceNumber(Request $request, StockOut $stockOut)
    {
        $user = $request->user();
        if (!in_array(strtolower($user->role), ['superadmin', 'developer'])) {
            return response()->json(['message' => 'Hanya Superadmin dan Developer yang dapat mengubah data Stock Out.'], 403);
        }

        $request->validate([
            'invoice_number_external' => 'required|string|max:255',
            'edit_reason'             => 'required|string|max:500',
            'invoice_proof'           => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        // Check duplicate invoice number (must not be used by a different DO/Stock Out group)
        $exists = StockOut::where('invoice_number_external', $request->invoice_number_external)
            ->where('do_number', '!=', $stockOut->do_number)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Nomor invoice ini sudah digunakan oleh transaksi lain.'], 422);
        }

        $oldInvoice = $stockOut->invoice_number_external ?? null;

        $invoicePath = null;
        if ($request->hasFile('invoice_proof')) {
            $invoicePath = $request->file('invoice_proof')->store('invoice-proofs', 'public');
        }

        DB::transaction(function () use ($stockOut, $request, $oldInvoice, $invoicePath) {
            $updateFields = [
                'invoice_number_external' => $request->invoice_number_external,
            ];
            if ($invoicePath) {
                $updateFields['invoice_proof_path'] = $invoicePath;
            }

            $applyToAll = $request->input('apply_to_all', '1') === '1';

            if ($stockOut->do_number && $applyToAll) {
                // 1. Update all stock out records sharing the same do_number
                DB::table('stock_outs')
                    ->where('do_number', $stockOut->do_number)
                    ->update($updateFields);

                // 2. Update all delivery orders sharing the same do_number
                $doUpdate = [
                    'invoice_number' => $request->invoice_number_external,
                ];
                if ($invoicePath) {
                    $doUpdate['invoice_proof_path'] = $invoicePath;
                }
                DB::table('delivery_orders')
                    ->where('do_number', $stockOut->do_number)
                    ->update($doUpdate);

                // 3. Update all inventory items linked to any of these stock outs
                $stockOutIds = DB::table('stock_outs')
                    ->where('do_number', $stockOut->do_number)
                    ->pluck('id');

                DB::table('inventory_items')
                    ->whereIn('stock_out_id', $stockOutIds)
                    ->update(['invoice_number' => $request->invoice_number_external]);
            } else {
                $stockOut->update($updateFields);

                $updated = InventoryItem::where('stock_out_id', $stockOut->id)
                    ->update(['invoice_number' => $request->invoice_number_external]);

                if ($updated === 0) {
                    if ($oldInvoice) {
                        InventoryItem::where('product_id', $stockOut->product_id)
                            ->where('invoice_number', $oldInvoice)
                            ->update(['invoice_number' => $request->invoice_number_external]);
                    } else {
                        InventoryItem::where('product_id', $stockOut->product_id)
                            ->where('invoice_number', 'LIKE', $stockOut->invoice_prefix . '-%')
                            ->whereRaw("CAST(regexp_replace(invoice_number, '^.*-', '') AS INTEGER) BETWEEN ? AND ?", [
                                $stockOut->invoice_start_number,
                                $stockOut->invoice_end_number
                            ])
                            ->update(['invoice_number' => $request->invoice_number_external]);
                    }
                }
            }
        });

        \App\Models\AuditLog::record(
            'updated',
            'Stock Out',
            "Edit invoice Stock Out #{$stockOut->id}: {$oldInvoice} → {$request->invoice_number_external} (Alasan: {$request->edit_reason})",
            ['invoice_number_external' => $oldInvoice],
            ['invoice_number_external' => $request->invoice_number_external],
            $stockOut->id
        );

        return response()->json([
            'message' => 'Nomor invoice berhasil diperbarui.',
            'stock_out' => $stockOut->fresh(),
        ]);
    }

    /**
     * Get the latest used invoice number.
     * GET /stock-outs/latest-invoice
     */
    public function latestInvoice()
    {
        $latest = StockOut::whereNotNull('invoice_number_external')
            ->where('invoice_number_external', '!=', '')
            ->orderBy('id', 'DESC')
            ->first();

        return response()->json([
            'latest_invoice' => $latest ? $latest->invoice_number_external : null
        ]);
    }
}
