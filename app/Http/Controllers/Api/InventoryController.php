<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    /**
     * Inventory summary: one row per product (battery type).
     */
    public function summary(Request $request)
    {
        // Automatically clean up old data where AVAILABLE or RESERVED items have non-empty invoice/serial numbers
        // Exclude returned units (is_returned) so their serial numbers are retained for Stock Out history.
        DB::table('inventory_items')
            ->whereIn('status', ['AVAILABLE', 'RESERVED'])
            ->where('is_returned', false)
            ->where(function($q) {
                $q->where('invoice_number', '!=', '-')
                  ->orWhere('serial_number', '!=', '-');
            })
            ->update(['invoice_number' => '-', 'serial_number' => '-']);

        $query = Product::query();

        if ($request->has('search')) {
            // Validate & sanitize: strip SQL meta-chars, limit length
            $search = (string) str($request->input('search', ''))
                ->limit(100)
                ->trim();

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                      ->orWhere('sn_code', 'like', '%' . $search . '%');
                });
            }
        }

        // Brand filtering for customers
        $user = $request->user();
        if ($user->role === 'customer') {
            // Discontinued products are hidden from customers entirely
            $query->where('status', '!=', \App\Models\Product::STATUS_DISCONTINUED);

            $profile = $user->customerProfile;
            $allowedBrands = $profile ? $profile->brands()->pluck('brands.name')->all() : [];

            if (!empty($allowedBrands)) {
                $query->where(function($q) use ($allowedBrands) {
                    $q->whereIn('brand', $allowedBrands)
                      ->orWhereIn('brand', array_map('strtoupper', $allowedBrands))
                      ->orWhereIn('brand', array_map('strtolower', $allowedBrands));

                    foreach ($allowedBrands as $brand) {
                        $q->orWhere('name', 'ilike', $brand . '%');
                    }
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $products = $query->latest()->get();
        $sixMonthsAgo = now()->subMonths(6);

        $data = $products->map(function (Product $product) use ($sixMonthsAgo, $user) {
            $available = $product->inventoryItems()->where('status', 'AVAILABLE')->count();

            // Latest stock-in date
            $latestStockIn = $product->stockIns()->latest()->first();
            $latestStockInDate = $latestStockIn?->received_date ?? $latestStockIn?->created_at?->toDateString();

            // Moving velocity: count actual items SOLD in last 6 months
            $pastSales = InventoryItem::where('product_id', $product->id)
                ->where('status', 'SOLD')
                ->where('sold_at', '>=', $sixMonthsAgo)
                ->count();
            $avgMonthly = round($pastSales / 6, 1);

            $movingStatus = 'SLOW';
            if ($avgMonthly >= 50) {
                $movingStatus = 'FAST';
            } elseif ($avgMonthly >= 15) {
                $movingStatus = 'MEDIUM';
            }

            $inferredBrand = $product->brand;
            if (empty($inferredBrand)) {
                $inferredBrand = 'Lainnya';
                foreach (\App\Models\Brand::orderBy('name')->get() as $brand) {
                    if (stripos($product->name, $brand->name) !== false) {
                        $inferredBrand = $brand->name;
                        break;
                    }
                }
            }

            $row = [
                'id'                  => $product->id,
                'sn_code'             => $product->sn_code,
                'name'                => $product->name,
                'category'            => $product->category,
                'brand'               => $inferredBrand,
                'status'              => $product->status ?? 'ACTIVE',
                'warranty_months'     => $product->warranty_months,
                'available'           => $available,
                'is_zero_stock'       => $available === 0,
                'is_low_stock'        => $available < $product->min_stock,
                'min_stock'           => $product->min_stock,
                'latest_stock_in_date'=> $latestStockInDate,
                'het'                 => $product->het,
            ];

            // Hide moving data from customers
            if ($user->role !== 'customer') {
                $row['moving_status']     = $movingStatus;
                $row['avg_monthly_sales'] = $avgMonthly;
            }

            return $row;
        });

        return response()->json(['data' => $data]);
    }

    /**
     * List AVAILABLE units across products — used by claim replacement
     * to allow cross-product swaps (e.g. discontinued models).
     */
    public function availableUnits(Request $request)
    {
        $user = Auth::user();
        if ($user->role === 'customer') {
            return response()->json(['message' => 'Anda tidak memiliki akses.'], 403);
        }

        $query = InventoryItem::where('status', 'AVAILABLE')
            ->with('product:id,name,sn_code,brand,status')
            ->latest();

        if ($request->filled('product_id')) {
            $query->where('product_id', (int) $request->input('product_id'));
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('serial_number', 'ilike', '%' . $search . '%')
                  ->orWhereHas('product', function ($pq) use ($search) {
                      $pq->where('name', 'ilike', '%' . $search . '%')
                         ->orWhere('sn_code', 'ilike', '%' . $search . '%');
                  });
            });
        }

        $items = $query->limit(200)->get()->map(fn (InventoryItem $item) => [
            'id'             => $item->id,
            'serial_number'  => $item->serial_number ?: '-',
            'invoice_number' => $item->invoice_number ?: '-',
            'product_id'     => $item->product_id,
            'product_name'   => $item->product?->name,
            'product_code'   => $item->product?->sn_code,
            'product_brand'  => $item->product?->brand,
            'product_status' => $item->product?->status ?? 'ACTIVE',
        ]);

        return response()->json(['data' => $items]);
    }


    /**
     * Detail inventory for a product — all individual items with invoice/warranty info.
     */
    public function detail($productId)
    {
        $user = Auth::user();
        if ($user->role === 'customer') {
            return response()->json(['message' => 'Anda tidak memiliki akses ke detail inventory.'], 403);
        }

        $product = Product::findOrFail($productId);
        $isCustomer = strtolower($user->role) === 'customer';

        $itemsQuery = InventoryItem::where('product_id', $productId)
            ->with(['buyer', 'replacementFor', 'replacedBy', 'stockIn', 'claims']);

        if ($isCustomer) {
            $itemsQuery->where('status', 'AVAILABLE');
        }

        $isCustomerRole = strtolower($user->role) === 'customer';

        $items = $itemsQuery->latest()
            ->get()
            ->map(function (InventoryItem $item) use ($product, $isCustomerRole) {
                // Find any claim where this item was the old item
                $outgoingClaim = $item->claims()->latest()->first();
                // Find any claim where this item was the replacement item
                $incomingClaim = \App\Models\Claim::where('replacement_item_id', $item->id)->latest()->first();

                $claimDetails = null;
                if ($outgoingClaim) {
                    $claimDetails = [
                        'type' => 'OUTGOING', // claimed & replaced
                        'claim_number' => $outgoingClaim->claim_number,
                        'reason' => $outgoingClaim->fault_description,
                        'date' => $outgoingClaim->created_at->toDateString(),
                        'status' => $outgoingClaim->status,
                        'replaced_with_sn' => $item->replacedBy?->serial_number ?? '-',
                    ];
                } elseif ($incomingClaim) {
                    $claimDetails = [
                        'type' => 'INCOMING', // issued as replacement
                        'claim_number' => $incomingClaim->claim_number,
                        'reason' => $incomingClaim->fault_description,
                        'date' => $incomingClaim->created_at->toDateString(),
                        'status' => $incomingClaim->status,
                        'replacement_for_sn' => $item->replacementFor?->serial_number ?? '-',
                    ];
                }

                return [
                    'id'                      => $item->id,
                    // Show '-' for SN and Invoice in inventory view (filled via Stock Out)
                    'serial_number'           => $isCustomerRole ? null : ($item->serial_number ?: '-'),
                    'invoice_number'          => $isCustomerRole ? null : ($item->invoice_number ?: '-'),
                    'status'                  => $item->status,
                    'buyer_name'              => $item->buyer?->name,
                    'buyer_id'                => $item->buyer_id,
                    'sold_at'                 => $item->sold_at?->toDateString(),
                    'warranty_start_date'     => $item->warranty_start_date ? Carbon::parse($item->warranty_start_date)->toDateString() : null,
                    'warranty_end_date'       => $item->warranty_end_date ? Carbon::parse($item->warranty_end_date)->toDateString() : null,
                    'remaining_warranty'      => $item->remaining_warranty,
                    'replacement_for_invoice' => $isCustomerRole ? null : $item->replacementFor?->invoice_number,
                    'replacement_for_sn'      => $isCustomerRole ? null : $item->replacementFor?->serial_number,
                    'replaced_by_invoice'     => $isCustomerRole ? null : $item->replacedBy?->invoice_number,
                    'replaced_by_sn'          => $isCustomerRole ? null : $item->replacedBy?->serial_number,
                    'stock_in'                => $item->stockIn ? ['source' => $item->stockIn->source] : null,
                    'notes'                   => $item->notes,
                    'created_at'              => $item->created_at->toDateString(),
                    'claim_details'           => $claimDetails,
                ];
            });

        $available = InventoryItem::where('product_id', $productId)->where('status', 'AVAILABLE')->count();
        $sold = InventoryItem::where('product_id', $productId)->where('status', 'SOLD')->count();
        $total = InventoryItem::where('product_id', $productId)->count();

        return response()->json([
            'product' => [
                'id' => $product->id,
                'sn_code' => $product->sn_code,
                'name' => $product->name,
                'category' => $product->category,
                'warranty_months' => $product->warranty_months,
            ],
            'summary' => [
                'total' => $total,
                'available' => $available,
                'sold' => $sold,
            ],
            'items' => $items,
        ]);
    }    public function invoiceDetail($invoiceNumber)
    {
        $item = InventoryItem::with(['product', 'buyer', 'stockIn', 'replacementFor', 'replacedBy', 'stockOut'])
            ->where('invoice_number', $invoiceNumber)
            ->firstOrFail();

        // Build simple chain
        $chain = [];
        if ($item->replacementFor) {
            $chain[] = [
                'id' => $item->replacementFor->id,
                'invoice_number' => $item->replacementFor->invoice_number,
                'status' => $item->replacementFor->status,
            ];
        }

        // Fetch DO details if stockOut is present
        $doDetails = null;
        $soNumber = '—';
        if ($item->stockOut) {
            $doNumber = $item->stockOut->do_number;
            if ($doNumber) {
                $do = DB::table('delivery_orders')->where('do_number', $doNumber)->first();
                if ($do) {
                    $doDetails = [
                        'do_number' => $do->do_number,
                        'status' => $do->status,
                        'delivery_date' => $do->delivery_date,
                        'proof_delivery_path' => $do->proof_delivery_path ? url('storage/' . $do->proof_delivery_path) : null,
                        'proof_arrived_path' => $do->proof_arrived_path ? url('storage/' . $do->proof_arrived_path) : null,
                    ];

                    // Sales Order is linked to Delivery Order
                    $so = DB::table('sales_orders')->where('id', $do->sales_order_id)->first();
                    if ($so) {
                        $soNumber = $so->so_number;
                    }
                }
            }
        }

        return response()->json([
            'item' => [
                'id' => $item->id,
                'invoice_number' => $item->invoice_number,
                'serial_number' => $item->serial_number,
                'status' => $item->status,
                'warranty_start_date' => $item->warranty_start_date ? Carbon::parse($item->warranty_start_date)->toDateString() : null,
                'warranty_end_date' => $item->warranty_end_date ? Carbon::parse($item->warranty_end_date)->toDateString() : null,
                'buyer' => $item->buyer ? [
                    'name' => $item->buyer->name,
                    'email' => $item->buyer->email,
                    'area' => env('APP_ENV') != 'dummy' ? null : null,
                ] : null,
                'product' => [
                    'name' => $item->product?->name,
                    'sn_code' => $item->product?->sn_code,
                    'category' => $item->product?->category,
                    'warranty_months' => $item->product?->warranty_months,
                ],
                'stock_in' => [
                    'source' => $item->stockIn?->source ?? 'Warehouse A'
                ],
                'stock_out' => $item->stockOut ? [
                    'do_number' => $item->stockOut->do_number,
                    'invoice_proof_path' => $item->stockOut->invoice_proof_path ? url('storage/' . $item->stockOut->invoice_proof_path) : null,
                    'proof_path' => $item->stockOut->proof_path ? url('storage/' . $item->stockOut->proof_path) : null,
                    'so_number' => $soNumber,
                ] : null,
                'replacement_for_sn'      => $item->replacementFor?->serial_number,
                'replacement_for_invoice' => $item->replacementFor?->invoice_number,
                'replaced_by_sn'          => $item->replacedBy?->serial_number,
                'replaced_by_invoice'     => $item->replacedBy?->invoice_number,
                'delivery_order' => $doDetails
            ],
            'replacement_chain' => $chain
        ]);
    }

    /**
     * Get inventory items owned by the authenticated user (e.g. distributor)
     */
    public function myInventory(Request $request)
    {
        $user = $request->user();

        $statuses = ['SOLD'];
        if ($request->has('status')) {
            $statuses = array_filter(explode(',', $request->input('status')));
        }

        $query = InventoryItem::with(['product', 'buyer.customerProfile.drm', 'stockOut', 'replacementFor', 'replacedBy', 'claims'])
            ->whereIn('status', $statuses);

        // Exclude items that are already in an active return process
        $returnedSns = \App\Models\ReturnOrder::where('status', '!=', 'REJECTED')
            ->whereNotNull('serial_numbers')
            ->get()
            ->flatMap(function($ro) {
                $sns = json_decode($ro->serial_numbers, true);
                return is_array($sns) ? $sns : [];
            })
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        if (!empty($returnedSns)) {
            $query->whereNotIn('serial_number', $returnedSns);
        }

        // Exclude items whose SalesOrder status is 'RETURN'
        $query->where(function($q) {
            $q->whereNull('stock_out_id')
              ->orWhereHas('stockOut', function($sq) {
                  $sq->where(function($sq2) {
                      $sq2->whereNull('do_number')
                          ->orWhereNotExists(function($sub) {
                              $sub->select(\DB::raw(1))
                                  ->from('delivery_orders')
                                  ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
                                  ->whereColumn('delivery_orders.do_number', 'stock_outs.do_number')
                                  ->where('sales_orders.status', '=', 'RETURN');
                          });
                  });
              });
        });

        if (strtolower($user->role) === 'customer') {
            $query->where('buyer_id', $user->id);
        } elseif (strtolower($user->role) === 'drm') {
            if ($request->has('buyer_id')) {
                $query->where('buyer_id', $request->buyer_id);
            } else {
                $query->whereHas('buyer.customerProfile', function($bq) use ($user) {
                    $bq->where('drm_id', $user->id);
                });
            }
        } else {
            // For administrative/management roles (including DDM)
            if ($request->has('buyer_id')) {
                $query->where('buyer_id', $request->buyer_id);
            }
        }

        $query->latest();

        if ($request->has('search')) {
            $search = (string) str($request->input('search', ''))->limit(100)->trim();
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('invoice_number', 'ilike', '%' . $search . '%')
                      ->orWhereHas('product', function ($q2) use ($search) {
                          $q2->where('name', 'ilike', '%' . $search . '%')
                             ->orWhere('sn_code', 'ilike', '%' . $search . '%');
                       });
                });
            }
        }

        $rawItems = $query->get();
        $doNumbers = $rawItems->pluck('stockOut.do_number')->filter()->unique();
        $dos = DB::table('delivery_orders')->whereIn('do_number', $doNumbers)->get()->keyBy('do_number');

        $items = $rawItems->map(function (\App\Models\InventoryItem $item) use ($dos) {
            $doNumber = $item->stockOut ? ($item->stockOut->do_number ?: '—') : '—';
            $deliveryDate = '—';
            if ($doNumber !== '—' && isset($dos[$doNumber])) {
                $do = $dos[$doNumber];
                $deliveryDate = $do->delivery_date ?: ($do->updated_at ? $do->updated_at->toDateString() : '—');
            }

            // Find any claim where this item was the old item
            $outgoingClaim = $item->claims()->latest()->first();
            // Find any claim where this item was the replacement item
            $incomingClaim = \App\Models\Claim::where('replacement_item_id', $item->id)->latest()->first();

            $claimDetails = null;
            if ($outgoingClaim) {
                $claimDetails = [
                    'type' => 'OUTGOING',
                    'claim_number' => $outgoingClaim->claim_number,
                    'reason' => $outgoingClaim->fault_description,
                    'date' => $outgoingClaim->created_at->toDateString(),
                    'status' => $outgoingClaim->status,
                    'replaced_with_sn' => $item->replacedBy?->serial_number ?? '-',
                ];
            } elseif ($incomingClaim) {
                $claimDetails = [
                    'type' => 'INCOMING',
                    'claim_number' => $incomingClaim->claim_number,
                    'reason' => $incomingClaim->fault_description,
                    'date' => $incomingClaim->created_at->toDateString(),
                    'status' => $incomingClaim->status,
                    'replacement_for_sn' => $item->replacementFor?->serial_number ?? '-',
                ];
            }

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'invoice_number' => $item->invoice_number,
                'serial_number' => $item->serial_number,
                'do_number' => $doNumber,
                'delivery_date' => $deliveryDate,
                'status' => $item->status,
                'warranty_start_date' => $item->warranty_start_date ? Carbon::parse($item->warranty_start_date)->toDateString() : null,
                'warranty_end_date' => $item->warranty_end_date ? Carbon::parse($item->warranty_end_date)->toDateString() : null,
                'replacement_for_invoice' => $item->replacementFor?->invoice_number,
                'replacement_for_sn'      => $item->replacementFor?->serial_number,
                'replaced_by_invoice'     => $item->replacedBy?->invoice_number,
                'replaced_by_sn'          => $item->replacedBy?->serial_number,
                'product' => [
                    'id' => $item->product?->id,
                    'name' => $item->product?->name,
                    'sn_code' => $item->product?->sn_code,
                    'category' => $item->product?->category,
                    'warranty_months' => $item->product?->warranty_months,
                ],
                'buyer' => $item->buyer ? [
                    'id' => $item->buyer->id,
                    'name' => $item->buyer->name,
                    'drm' => $item->buyer->customerProfile?->drm?->name ?? '—',
                ] : null,
                'claim_details' => $claimDetails,
            ];
        });

        return response()->json(['data' => $items]);
    }

    /**
     * Update manual serial number of an inventory item
     */
    public function updateSerialNumber(Request $request, $id)
    {
        $request->validate([
            'serial_number' => 'required|string|max:255',
        ]);

        $item = InventoryItem::findOrFail($id);

        // Optional: Check if SN already exists and is not this item
        $exists = InventoryItem::where('serial_number', $request->serial_number)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Serial Number sudah terpakai pada item lain.'], 422);
        }

        $oldSn = $item->serial_number;
        $item->update(['serial_number' => $request->serial_number]);

        AuditLog::record(
            'updated',
            'Battery',
            "Mengubah Serial Number item {$item->invoice_number} dari {$oldSn} menjadi {$request->serial_number}",
            ['serial_number' => $oldSn],
            ['serial_number' => $request->serial_number],
            $item->id
        );

        return response()->json([
            'message' => 'Serial Number berhasil diperbarui',
            'item' => $item
        ]);
    }

    /**
     * Bulk update serial numbers from a range (e.g. MEN26AEK00000001 to MEN26AEK00000698)
     * POST /inventory/items/bulk-sn
     */
    public function bulkUpdateSerialNumbers(Request $request)
    {
        $request->validate([
            'stock_out_id' => 'required|integer|exists:stock_outs,id',
            'sn_start'     => 'required|string|min:3',
            'sn_end'       => 'required|string|min:3',
        ]);

        $stockOut = \App\Models\StockOut::findOrFail($request->stock_out_id);

        // Parse SN: split prefix (alpha) from numeric suffix
        $parseSnParts = function (string $sn): array {
            // Match trailing digits
            if (preg_match('/^(.*?)(\d+)$/', $sn, $m)) {
                return ['prefix' => $m[1], 'number' => (int) $m[2], 'padLen' => strlen($m[2])];
            }
            return ['prefix' => $sn, 'number' => 0, 'padLen' => 0];
        };

        $startParts = $parseSnParts($request->sn_start);
        $endParts   = $parseSnParts($request->sn_end);

        if ($startParts['prefix'] !== $endParts['prefix']) {
            return response()->json(['message' => 'Prefix SN awal dan akhir harus sama.'], 422);
        }

        $snPrefix = $startParts['prefix'];
        $snStart  = $startParts['number'];
        $snEnd    = $endParts['number'];
        $padLen   = $startParts['padLen'];

        if ($snStart > $snEnd) {
            return response()->json(['message' => 'SN Awal harus lebih kecil dari SN Akhir.'], 422);
        }

        $totalSns = $snEnd - $snStart + 1;

        // Find inventory items for this stock out using the exact same robust logic as StockOutController::getItems
        $items = InventoryItem::where('stock_out_id', $stockOut->id)
            ->orderBy('id', 'ASC')
            ->get();

        if ($items->isEmpty()) {
            if ($stockOut->invoice_number_external) {
                $items = InventoryItem::where('product_id', $stockOut->product_id)
                    ->where('invoice_number', $stockOut->invoice_number_external)
                    ->orderBy('id', 'ASC')
                    ->get();
            } else {
                $items = InventoryItem::where('product_id', $stockOut->product_id)
                    ->where('invoice_number', 'LIKE', $stockOut->invoice_prefix . '-%')
                    ->whereRaw("CAST(regexp_replace(invoice_number, '^.*-', '') AS INTEGER) BETWEEN ? AND ?", [
                        $stockOut->invoice_start_number,
                        $stockOut->invoice_end_number
                    ])
                    ->orderByRaw("CAST(regexp_replace(invoice_number, '^.*-', '') AS INTEGER) ASC")
                    ->get();
            }
        }

        // Sort items by invoice_number using natural comparison, and fallback to id ASC to match frontend exactly
        $items = $items->sort(function($a, $b) {
            $cleanA = preg_replace_callback('/\d+/', function($m) {
                return str_pad($m[0], 10, '0', STR_PAD_LEFT);
            }, $a->invoice_number);

            $cleanB = preg_replace_callback('/\d+/', function($m) {
                return str_pad($m[0], 10, '0', STR_PAD_LEFT);
            }, $b->invoice_number);

            $cmp = strcmp($cleanA, $cleanB);
            if ($cmp !== 0) {
                return $cmp;
            }

            return $a->id <=> $b->id;
        })->values();

        if ($items->isEmpty()) {
            return response()->json(['message' => 'Tidak ada item ditemukan untuk stock out ini.'], 422);
        }

        if ($totalSns !== $items->count()) {
            return response()->json([
                'message' => "Jumlah SN dalam range ({$totalSns}) tidak sama dengan jumlah item ({$items->count()}). Harap sesuaikan range.",
                'sn_count' => $totalSns,
                'item_count' => $items->count(),
            ], 422);
        }

        $updated = [];
        $snIndex = $snStart;

        foreach ($items as $item) {
            $newSn = $snPrefix . str_pad($snIndex, $padLen, '0', STR_PAD_LEFT);
            $oldSn = $item->serial_number;

            // Check uniqueness
            $exists = InventoryItem::where('serial_number', $newSn)
                ->where('id', '!=', $item->id)
                ->exists();

            if ($exists) {
                return response()->json(['message' => "SN {$newSn} sudah digunakan oleh item lain."], 422);
            }

            $item->update(['serial_number' => $newSn]);

            AuditLog::record(
                'updated',
                'Battery',
                "Bulk update SN: {$item->invoice_number} | {$oldSn} → {$newSn}",
                ['serial_number' => $oldSn],
                ['serial_number' => $newSn],
                $item->id
            );

            $updated[] = ['invoice_number' => $item->invoice_number, 'serial_number' => $newSn];
            $snIndex++;
        }

        return response()->json([
            'message' => "Berhasil memperbarui {$items->count()} Serial Number.",
            'updated' => $updated,
        ]);
    }

    public function lookupBySn(Request $request)
    {
        $request->validate([
            'serial_number' => 'required|string'
        ]);

        $item = InventoryItem::with(['product', 'buyer', 'stockOut'])
            ->where('serial_number', $request->serial_number)
            ->first();

        if (!$item) {
            return response()->json(['message' => 'Serial Number tidak ditemukan.'], 404);
        }

        $doNumber = '—';
        $deliveryDate = '—';

        if ($item->stockOut) {
            $doNumber = $item->stockOut->do_number ?: '—';
            $do = DB::table('delivery_orders')->where('do_number', $doNumber)->first();
            if ($do) {
                $deliveryDate = $do->delivery_date ?: ($do->updated_at ? Carbon::parse($do->updated_at)->toDateString() : '—');
            }
        }

        if ($doNumber === '—') {
            $do = DB::table('delivery_orders')
                ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
                ->where('delivery_orders.customer_id', $item->buyer_id)
                ->where('sales_orders.product_id', $item->product_id)
                ->select('delivery_orders.*')
                ->orderBy('delivery_orders.id', 'desc')
                ->first();
            if ($do) {
                $doNumber = $do->do_number;
                $deliveryDate = $do->delivery_date ?: ($do->updated_at ? Carbon::parse($do->updated_at)->toDateString() : '—');
            }
        }

        return response()->json([
            'serial_number' => $item->serial_number,
            'invoice_number' => $item->invoice_number,
            'product_name' => $item->product ? $item->product->name : '—',
            'product_id' => $item->product_id,
            'buyer_id' => $item->buyer_id,
            'buyer_name' => $item->buyer ? $item->buyer->name : '—',
            'do_number' => $doNumber,
            'delivery_date' => $deliveryDate,
            'inventory_item_id' => $item->id
        ]);
    }

    public function batteryCustomers(Request $request)
    {
        $user = Auth::user();
        $query = \App\Models\User::where('role', 'customer');

        if ($user->role === 'DRM') {
            $query->whereHas('customerProfile', function($q) use ($user) {
                $q->where('drm_id', $user->id);
            });
        } elseif ($user->role !== 'DDM' && !$user->isGod()) {
             $query->whereHas('inventoryItems', function($q) {
                 $q->where('status', 'SOLD');

                 // Exclude items that are already in an active return process
                 $returnedSns = \App\Models\ReturnOrder::where('status', '!=', 'REJECTED')
                     ->whereNotNull('serial_numbers')
                     ->get()
                     ->flatMap(function($ro) {
                         $sns = json_decode($ro->serial_numbers, true);
                         return is_array($sns) ? $sns : [];
                     })
                     ->filter()
                     ->unique()
                     ->values()
                     ->toArray();

                 if (!empty($returnedSns)) {
                     $q->whereNotIn('serial_number', $returnedSns);
                 }

                 // Exclude items whose SalesOrder status is 'RETURN'
                 $q->where(function($sq) {
                     $sq->whereNull('stock_out_id')
                       ->orWhereHas('stockOut', function($sq2) {
                           $sq2->where(function($sq3) {
                               $sq3->whereNull('do_number')
                                   ->orWhereNotExists(function($sub) {
                                       $sub->select(\DB::raw(1))
                                           ->from('delivery_orders')
                                           ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
                                           ->whereColumn('delivery_orders.do_number', 'stock_outs.do_number')
                                           ->where('sales_orders.status', '=', 'RETURN');
                                       });
                               });
                       });
                 });
             });
        }

        $customers = $query->
        with('customerProfile')
        ->withCount(['inventoryItems as battery_count' => function ($q) {
            $q->where('status', 'SOLD');

            // Exclude items that are already in an active return process
            $returnedSns = \App\Models\ReturnOrder::where('status', '!=', 'REJECTED')
                ->whereNotNull('serial_numbers')
                ->get()
                ->flatMap(function($ro) {
                    $sns = json_decode($ro->serial_numbers, true);
                    return is_array($sns) ? $sns : [];
                })
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            if (!empty($returnedSns)) {
                $q->whereNotIn('serial_number', $returnedSns);
            }

            // Exclude items whose SalesOrder status is 'RETURN'
            $q->where(function($sq) {
                $sq->whereNull('stock_out_id')
                  ->orWhereHas('stockOut', function($sq2) {
                      $sq2->where(function($sq3) {
                          $sq3->whereNull('do_number')
                              ->orWhereNotExists(function($sub) {
                                  $sub->select(\DB::raw(1))
                                      ->from('delivery_orders')
                                      ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
                                      ->whereColumn('delivery_orders.do_number', 'stock_outs.do_number')
                                      ->where('sales_orders.status', '=', 'RETURN');
                              });
                      });
                  });
            });
        }])->get();

        return response()->json(['data' => $customers]);
    }

    public function updateItem(Request $request, $id)
    {
        if (!$request->user()->hasPermission('can_update', 'Inventory')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk mengubah data item inventory.'], 403);
        }

        $item = InventoryItem::findOrFail($id);
        $oldValues = $item->toArray();

        $validated = $request->validate([
            'serial_number' => 'required|string|max:255',
            'invoice_number' => 'required|string|max:255',
            'status' => 'required|string|in:AVAILABLE,RESERVED,SOLD,DELIVERED,CLAIMED,REPLACED,PENDING_SCRAP,SCRAP,scrapped,returned',
            'buyer_id' => 'nullable|integer|exists:users,id',
            'warranty_start_date' => 'nullable|date',
            'warranty_end_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        // Validate serial number uniqueness if changed and not empty/placeholder '-'
        if ($validated['serial_number'] !== '-' && $validated['serial_number'] !== $item->serial_number) {
            $exists = InventoryItem::where('serial_number', $validated['serial_number'])
                ->where('id', '!=', $id)
                ->exists();
            if ($exists) {
                return response()->json(['message' => 'Serial Number sudah terpakai pada item lain.'], 422);
            }
        }

        $item->update($validated);

        // Record Audit Log
        AuditLog::record(
            'updated',
            'Battery',
            "Mengubah data item inventory SN: {$item->serial_number} / INV: {$item->invoice_number}",
            $oldValues,
            $item->fresh()->toArray(),
            $item->id
        );

        return response()->json([
            'message' => 'Item inventory berhasil diperbarui.',
            'item' => $item
        ]);
    }

    public function deleteItem(Request $request, $id)
    {
        if (!$request->user()->hasPermission('can_delete', 'Inventory')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus item inventory.'], 403);
        }

        $item = InventoryItem::findOrFail($id);

        DB::transaction(function () use ($item) {
            $itemId = $item->id;

            // Delete claim_replacements linked to this item
            DB::table('claim_replacements')
                ->where('old_inventory_item_id', $itemId)
                ->orWhere('new_inventory_item_id', $itemId)
                ->delete();

            // Delete claims linked to this item
            $claimIds = DB::table('claims')
                ->where('inventory_item_id', $itemId)
                ->orWhere('replacement_item_id', $itemId)
                ->pluck('id');

            if ($claimIds->isNotEmpty()) {
                DB::table('claim_goodwill_reviews')->whereIn('claim_id', $claimIds)->delete();
                DB::table('claims')->whereIn('id', $claimIds)->delete();
            }

            // Delete DO items linked to this item
            DB::table('delivery_order_items')->where('inventory_item_id', $itemId)->delete();

            // Delete Stock Out items linked to this item
            DB::table('stock_out_items')->where('inventory_item_id', $itemId)->delete();

            // Delete Stock In items linked to this item
            DB::table('stock_in_items')->where('inventory_item_id', $itemId)->delete();

            // Finally delete the item
            $item->delete();
        });

        // Record Audit Log
        AuditLog::record(
            'deleted',
            'Battery',
            "Menghapus item inventory SN: {$item->serial_number} / INV: {$item->invoice_number} beserta semua data terkait.",
            $item->toArray(),
            [],
            0
        );

        return response()->json([
            'message' => 'Item inventory dan semua data terkait berhasil dihapus.'
        ]);
    }
}
