<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=========================================\n";
echo "MAJESTY STOCK RESET TRANSACTIONS SCRIPT\n";
echo "=========================================\n";

try {
    DB::beginTransaction();

    echo "Disabling constraints...\n";
    DB::statement('SET CONSTRAINTS ALL DEFERRED');

    $tables = [
        'claim_replacements',
        'claim_goodwill_reviews',
        'claims',
        'scrap_settlements',
        'return_orders',
        'stock_outs',
        'delivery_orders',
        'sales_orders',
        'inventory_items',
        'stock_ins'
    ];

    foreach ($tables as $table) {
        echo "Truncating table: {$table}...\n";
        DB::statement("TRUNCATE TABLE \"{$table}\" RESTART IDENTITY CASCADE");
    }

    DB::commit();
    echo "=========================================\n";
    echo "SUCCESS: All transaction and inventory tables truncated successfully!\n";
    echo "=========================================\n";
} catch (\Exception $e) {
    DB::rollBack();
    echo "=========================================\n";
    echo "ERROR: Truncation failed!\n";
    echo "Details: " . $e->getMessage() . "\n";
    echo "=========================================\n";
}
