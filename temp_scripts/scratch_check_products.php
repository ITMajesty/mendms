<?php
require __DIR__.'/bootstrap/app.php';
$app = app();
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$p = \App\Models\Product::find(1);
echo 'Product 1: ' . ($p ? 'Exists' : 'NOT FOUND') . "\n";

$item = \App\Models\InventoryItem::find(101);
echo 'Item 101 Product ID: ' . ($item ? $item->product_id : 'NOT FOUND') . "\n";

$claimProdId = \DB::table('claims')->pluck('product_id')->unique()->toArray();
echo 'Existing Claim Product IDs: ' . implode(',', $claimProdId) . "\n";
