<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->has('search')) {
            $search = (string) str($request->input('search', ''))->limit(100)->trim();
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'ilike', '%' . $search . '%')
                      ->orWhere('sn_code', 'ilike', '%' . $search . '%');
                });
            }
        }

        // Brand filtering
        $user = $request->user();
        $targetUserId = $request->input('customer_id');
        
        // If customer role, they can only see their own allowed brands
        if ($user && $user->role === 'customer') {
            $targetUserId = $user->id;
        }

        if ($targetUserId) {
            $targetUser = \App\Models\User::with('customerProfile')->find($targetUserId);
            $profile = $targetUser?->customerProfile;
            if ($profile) {
                $allowedBrands = $profile->brands()->pluck('brands.name')->all();
                
                if (!empty($allowedBrands)) {
                    $query->where(function($q) use ($allowedBrands) {
                        // Search by brand column
                        $q->whereIn('brand', $allowedBrands)
                          ->orWhereIn('brand', array_map('strtoupper', $allowedBrands));
                        
                        // ALSO search by name prefix (first word)
                        foreach ($allowedBrands as $brand) {
                            $q->orWhere('name', 'ilike', $brand . '%');
                        }
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }
        }

        return response()->json($query->latest()->get());
    }

    public function show(Product $product)
    {
        return response()->json($product);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sn_code' => 'required|string|unique:products,sn_code',
            'category' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'warranty_months' => 'required|integer|min:1',
            'min_stock' => 'required|integer|min:1',
            'target_monthly' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'het' => 'nullable|numeric|min:0',
        ]);

        $product = Product::create($validated);

        // Record Audit Log
        \App\Models\AuditLog::record(
            'created',
            'Battery',
            "Master Data: Menambahkan tipe baterai {$product->name} (Kode: {$product->sn_code})",
            [],
            $product->toArray(),
            $product->id
        );

        return response()->json($product);
    }

    /**
     * Discontinue a product: still visible to customers, but no longer orderable.
     * Remaining stock can only leave via claim/warranty replacement.
     */
    public function discontinue(Request $request, Product $product)
    {
        if (!$this->canDiscontinue($request->user())) {
            return response()->json(['message' => 'Hanya Superadmin dan Direktur yang dapat mendiscontinue tipe baterai.'], 403);
        }

        if ($product->status === Product::STATUS_DISCONTINUED) {
            return response()->json(['message' => 'Tipe baterai sudah berstatus DISCONTINUED.'], 422);
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $oldValues = $product->toArray();

        $product->update([
            'status'              => Product::STATUS_DISCONTINUED,
            'discontinued_at'     => now(),
            'discontinued_by'     => $request->user()->id,
            'discontinued_reason' => $validated['reason'] ?? null,
        ]);

        // Notify all customers with access to this brand
        $this->notifyBrandCustomers($product, 'product_discontinued', 'Tipe Baterai Tidak Dijual Lagi',
            "Tipe baterai {$product->name} ({$product->sn_code}) sudah tidak dijual. Pesanan baru tidak dapat dibuat. Klaim garansi & return tetap dilayani."
        );

        \App\Models\AuditLog::record(
            'updated',
            'Battery',
            "Master Data: Mendiscontinue tipe baterai {$product->name} (Kode: {$product->sn_code})" . (!empty($validated['reason']) ? " | Alasan: {$validated['reason']}" : ''),
            $oldValues,
            $product->fresh()->toArray(),
            $product->id
        );

        return response()->json(['message' => "Tipe baterai {$product->name} didiscontinue.", 'data' => $product->fresh()]);
    }

    /**
     * Reactivate a discontinued product.
     */
    public function reactivate(Request $request, Product $product)
    {
        if (!$this->canDiscontinue($request->user())) {
            return response()->json(['message' => 'Hanya Superadmin dan Direktur yang dapat mengaktifkan kembali tipe baterai.'], 403);
        }

        if ($product->status !== Product::STATUS_DISCONTINUED) {
            return response()->json(['message' => 'Tipe baterai tidak sedang DISCONTINUED.'], 422);
        }

        $oldValues = $product->toArray();

        $product->update([
            'status'              => Product::STATUS_ACTIVE,
            'discontinued_at'     => null,
            'discontinued_by'     => null,
            'discontinued_reason' => null,
        ]);

        $this->notifyBrandCustomers($product, 'product_reactivated', 'Tipe Baterai Aktif Kembali',
            "Tipe baterai {$product->name} ({$product->sn_code}) kembali tersedia untuk pemesanan."
        );

        \App\Models\AuditLog::record(
            'updated',
            'Battery',
            "Master Data: Mengaktifkan kembali tipe baterai {$product->name} (Kode: {$product->sn_code}).",
            $oldValues,
            $product->fresh()->toArray(),
            $product->id
        );

        return response()->json(['message' => "Tipe baterai {$product->name} aktif kembali.", 'data' => $product->fresh()]);
    }

    private function canDiscontinue($user): bool
    {
        return in_array($user?->role, ['superadmin', 'developer', 'direktur']);
    }

    private function notifyBrandCustomers(Product $product, string $type, string $title, string $message): void
    {
        $brand = $product->brand;
        if (!$brand) {
            return;
        }

        $brandModel = \App\Models\Brand::where('name', $brand)->first();
        if (!$brandModel) {
            return;
        }

        $customers = \App\Models\User::where('role', 'customer')
            ->whereHas('customerProfile.brands', function ($q) use ($brandModel) {
                $q->where('brands.id', $brandModel->id);
            })
            ->get();

        foreach ($customers as $customer) {
            \App\Models\Notification::send(
                $customer->id,
                $type,
                $title,
                $message,
                ['product_id' => $product->id]
            );
        }
    }

    public function update(Request $request, Product $product)
    {
        $oldValues = $product->toArray();
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'sn_code' => 'sometimes|string|unique:products,sn_code,' . $product->id,
            'category' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'warranty_months' => 'sometimes|integer|min:1',
            'min_stock' => 'sometimes|integer|min:1',
            'target_monthly' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'edit_reason' => 'sometimes|string|max:255', // Optional but recommended
            'het' => 'nullable|numeric|min:0',
        ]);

        $product->update($validated);

        // Record Audit Log
        \App\Models\AuditLog::record(
            'updated',
            'Battery',
            "Mengubah data produk {$product->name}",
            $oldValues,
            $product->fresh()->toArray(),
            $product->id
        );

        return response()->json($product);
    }

    public function destroy(Request $request, Product $product)
    {
        if (!$request->user()->hasPermission('can_delete', 'Inventory')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus tipe baterai.'], 403);
        }

        DB::transaction(function () use ($product) {
            $productId = $product->id;

            // Pluck all inventory items IDs
            $itemIds = DB::table('inventory_items')->where('product_id', $productId)->pluck('id')->toArray();

            if (!empty($itemIds)) {
                $chunks = array_chunk($itemIds, 1000);

                foreach ($chunks as $chunk) {
                    // 1. Delete claim_replacements
                    DB::table('claim_replacements')->whereIn('old_inventory_item_id', $chunk)->delete();
                    DB::table('claim_replacements')->whereIn('new_inventory_item_id', $chunk)->delete();

                    // 3. Delete claims linked to these items
                    DB::table('claims')->whereIn('inventory_item_id', $chunk)->delete();
                    DB::table('claims')->whereIn('replacement_item_id', $chunk)->delete();

                    // 4. Delete delivery_order_items
                    DB::table('delivery_order_items')->whereIn('inventory_item_id', $chunk)->delete();

                    // 5. Delete stock_out_items
                    DB::table('stock_out_items')->whereIn('inventory_item_id', $chunk)->delete();

                    // 6. Delete stock_in_items
                    DB::table('stock_in_items')->whereIn('inventory_item_id', $chunk)->delete();
                }
            }

            // 2. Delete claim_goodwill_reviews linked to claims of this product
            $claimIds = DB::table('claims')->where('product_id', $productId)->pluck('id')->toArray();
            if (!empty($claimIds)) {
                $claimChunks = array_chunk($claimIds, 1000);
                foreach ($claimChunks as $chunk) {
                    DB::table('claim_goodwill_reviews')->whereIn('claim_id', $chunk)->delete();
                }
            }

            // Delete claims and stock-in items of the product itself
            DB::table('claims')->where('product_id', $productId)->delete();
            DB::table('stock_in_items')->where('product_id', $productId)->delete();

            // 7. Delete delivery_orders and delivery_order_items linked to sales_orders
            $soIds = DB::table('sales_orders')->where('product_id', $productId)->pluck('id')->toArray();
            if (!empty($soIds)) {
                $doIds = DB::table('delivery_orders')->whereIn('sales_order_id', $soIds)->pluck('id')->toArray();
                if (!empty($doIds)) {
                    $doChunks = array_chunk($doIds, 1000);
                    foreach ($doChunks as $chunk) {
                        DB::table('delivery_order_items')->whereIn('delivery_order_id', $chunk)->delete();
                        DB::table('delivery_orders')->whereIn('id', $chunk)->delete();
                    }
                }
                DB::table('sales_orders')->whereIn('id', $soIds)->delete();
            }

            // 8. Delete stock_outs and stock_ins of this product
            $stockOutIds = DB::table('stock_outs')->where('product_id', $productId)->pluck('id')->toArray();
            if (!empty($stockOutIds)) {
                $soChunks = array_chunk($stockOutIds, 1000);
                foreach ($soChunks as $chunk) {
                    DB::table('stock_out_items')->whereIn('stock_out_id', $chunk)->delete();
                    DB::table('stock_outs')->whereIn('id', $chunk)->delete();
                }
            }

            $stockInIds = DB::table('stock_ins')->where('product_id', $productId)->pluck('id')->toArray();
            if (!empty($stockInIds)) {
                $siChunks = array_chunk($stockInIds, 1000);
                foreach ($siChunks as $chunk) {
                    DB::table('stock_in_items')->whereIn('stock_in_id', $chunk)->delete();
                    DB::table('stock_ins')->whereIn('id', $chunk)->delete();
                }
            }

            // 9. Delete purchase_orders of this product
            DB::table('purchase_orders')->where('product_id', $productId)->delete();

            // 10. Delete return_orders of this product
            DB::table('return_orders')->where('product_id', $productId)->delete();

            // 11. Finally delete inventory_items and the product itself
            DB::table('inventory_items')->where('product_id', $productId)->delete();
            $product->delete();
        });

        // Record Audit Log
        \App\Models\AuditLog::record(
            'deleted',
            'Battery',
            "Master Data: Paksa menghapus tipe baterai {$product->name} (Kode: {$product->sn_code}) beserta semua data terkait.",
            $product->toArray(),
            [],
            0
        );

        return response()->json(['message' => 'Tipe baterai dan semua data terkait berhasil dihapus total.']);
    }

    public function bulkDestroy(Request $request)
    {
        if (!$request->user()->hasPermission('can_delete', 'Inventory')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus tipe baterai.'], 403);
        }

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:products,id',
        ]);

        $productIds = $validated['ids'];

        DB::transaction(function () use ($productIds) {
            foreach ($productIds as $productId) {
                // Pluck all inventory items IDs
                $itemIds = DB::table('inventory_items')->where('product_id', $productId)->pluck('id')->toArray();

                if (!empty($itemIds)) {
                    $chunks = array_chunk($itemIds, 1000);

                    foreach ($chunks as $chunk) {
                        // 1. Delete claim_replacements
                        DB::table('claim_replacements')->whereIn('old_inventory_item_id', $chunk)->delete();
                        DB::table('claim_replacements')->whereIn('new_inventory_item_id', $chunk)->delete();

                        // 3. Delete claims linked to these items
                        DB::table('claims')->whereIn('inventory_item_id', $chunk)->delete();
                        DB::table('claims')->whereIn('replacement_item_id', $chunk)->delete();

                        // 4. Delete delivery_order_items
                        DB::table('delivery_order_items')->whereIn('inventory_item_id', $chunk)->delete();

                        // 5. Delete stock_out_items
                        DB::table('stock_out_items')->whereIn('inventory_item_id', $chunk)->delete();

                        // 6. Delete stock_in_items
                        DB::table('stock_in_items')->whereIn('inventory_item_id', $chunk)->delete();
                    }
                }

                // 2. Delete claim_goodwill_reviews linked to claims of this product
                $claimIds = DB::table('claims')->where('product_id', $productId)->pluck('id')->toArray();
                if (!empty($claimIds)) {
                    $claimChunks = array_chunk($claimIds, 1000);
                    foreach ($claimChunks as $chunk) {
                        DB::table('claim_goodwill_reviews')->whereIn('claim_id', $chunk)->delete();
                    }
                }

                // Delete claims and stock-in items of the product itself
                DB::table('claims')->where('product_id', $productId)->delete();
                DB::table('stock_in_items')->where('product_id', $productId)->delete();

                // 7. Delete delivery_orders and delivery_order_items linked to sales_orders
                $soIds = DB::table('sales_orders')->where('product_id', $productId)->pluck('id')->toArray();
                if (!empty($soIds)) {
                    $doIds = DB::table('delivery_orders')->whereIn('sales_order_id', $soIds)->pluck('id')->toArray();
                    if (!empty($doIds)) {
                        $doChunks = array_chunk($doIds, 1000);
                        foreach ($doChunks as $chunk) {
                            DB::table('delivery_order_items')->whereIn('delivery_order_id', $chunk)->delete();
                            DB::table('delivery_orders')->whereIn('id', $chunk)->delete();
                        }
                    }
                    DB::table('sales_orders')->whereIn('id', $soIds)->delete();
                }

                // 8. Delete stock_outs and stock_ins of this product
                $stockOutIds = DB::table('stock_outs')->where('product_id', $productId)->pluck('id')->toArray();
                if (!empty($stockOutIds)) {
                    $soChunks = array_chunk($stockOutIds, 1000);
                    foreach ($soChunks as $chunk) {
                        DB::table('stock_out_items')->whereIn('stock_out_id', $chunk)->delete();
                        DB::table('stock_outs')->whereIn('id', $chunk)->delete();
                    }
                }

                $stockInIds = DB::table('stock_ins')->where('product_id', $productId)->pluck('id')->toArray();
                if (!empty($stockInIds)) {
                    $siChunks = array_chunk($stockInIds, 1000);
                    foreach ($siChunks as $chunk) {
                        DB::table('stock_in_items')->whereIn('stock_in_id', $chunk)->delete();
                        DB::table('stock_ins')->whereIn('id', $chunk)->delete();
                    }
                }

                // 9. Delete purchase_orders of this product
                DB::table('purchase_orders')->where('product_id', $productId)->delete();

                // 10. Delete return_orders of this product
                DB::table('return_orders')->where('product_id', $productId)->delete();

                // 11. Finally delete inventory_items and the product itself
                DB::table('inventory_items')->where('product_id', $productId)->delete();
                
                $product = Product::find($productId);
                if ($product) {
                    // Record Audit Log
                    \App\Models\AuditLog::record(
                        'deleted',
                        'Battery',
                        "Master Data: Paksa menghapus tipe baterai {$product->name} (Kode: {$product->sn_code}) beserta semua data terkait secara bulk.",
                        $product->toArray(),
                        [],
                        0
                    );
                    $product->delete();
                }
            }
        });

        return response()->json(['message' => 'Tipe baterai yang dipilih dan semua data terkait berhasil dihapus total.']);
    }
}
