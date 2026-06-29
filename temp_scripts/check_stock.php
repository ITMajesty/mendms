<?php

use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$productCode = 'MF-55B24L-E';

echo "Checking Product: $productCode\n";

$product = DB::table('products')->where('sku', $productCode)->first();
if (!$product) {
    echo "Product not found!\n";
    exit;
}

$items = DB::table('inventory_items')
    ->where('product_id', $product->id)
    ->select('status', DB::raw('count(*) as total'), 'reserved_for_do_id')
    ->groupBy('status', 'reserved_for_do_id')
    ->get();

echo "Inventory Status for Product ID: {$product->id}\n";
echo "------------------------------------------\n";
foreach ($items as $it) {
    echo "STATUS: {$it->status} | TOTAL: {$it->total} | RESERVED FOR DO: " . ($it->reserved_for_do_id ?? 'NONE') . "\n";
}
echo "------------------------------------------\n";

$holdDOs = DB::table('delivery_orders')
    ->where('sales_order_id', function($q) use ($product) {
        $q->select('id')->from('sales_orders')->where('product_id', $product->id);
    })
    ->where('status', 'HOLD')
    ->get();

echo "Backorder (HOLD) DOs for this product:\n";
foreach ($holdDOs as $do) {
    echo "DO ID: {$do->id} | QTY HOLD: {$do->qty_hold}\n";
}
