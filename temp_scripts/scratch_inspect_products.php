<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Product;

$products = Product::select('brand', \DB::raw('count(*) as total'))
    ->groupBy('brand')
    ->get();

echo "Brands found in DB:\n";
foreach ($products as $p) {
    echo "- [" . ($p->brand ?? 'NULL') . "]: " . $p->total . " products\n";
}

$allProducts = Product::limit(10)->get();
echo "\nSample Products:\n";
foreach ($allProducts as $p) {
    echo "- " . $p->name . " (Brand: " . ($p->brand ?? 'NULL') . ", Category: " . ($p->category ?? 'NULL') . ")\n";
}
