<?php

use Illuminate\Support\Facades\DB;
use App\Models\InventoryItem;
use App\Models\DeliveryOrder;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

DB::transaction(function() {
    // 1. Get all active DOs that need stock
    $activeDOs = DB::table('delivery_orders')
        ->whereIn('status', ['DRAFT', 'DELIVERING', 'WAITING_APPROVAL'])
        ->where('qty_ready', '>', 0)
        ->orderBy('id', 'asc')
        ->get();

    echo "Found " . $activeDOs->count() . " active DOs to fix.\n";

    foreach ($activeDOs as $do) {
        // Count how many items are already reserved for this DO
        $reservedCount = DB::table('inventory_items')
            ->where('reserved_for_do_id', $do->id)
            ->count();

        $needed = $do->qty_ready - $reservedCount;

        if ($needed > 0) {
            echo "DO #{$do->do_number} needs {$needed} more items reserved...\n";

            // Try to find AVAILABLE items or RESERVED items without a DO_ID
            $items = DB::table('inventory_items')
                ->where('product_id', function($q) use ($do) {
                    $q->select('product_id')->from('sales_orders')->where('id', $do->sales_order_id);
                })
                ->where(function($q) {
                    $q->where('status', 'AVAILABLE')
                      ->orWhere(function($sq) {
                          $sq->where('status', 'RESERVED')->whereNull('reserved_for_do_id');
                      });
                })
                ->orderBy('id', 'asc')
                ->limit($needed)
                ->pluck('id');

            if ($items->count() > 0) {
                DB::table('inventory_items')->whereIn('id', $items)->update([
                    'status' => 'RESERVED',
                    'reserved_for_do_id' => $do->id,
                    'updated_at' => now()
                ]);
                echo "Successfully reserved " . $items->count() . " items for DO #{$do->do_number}.\n";
            } else {
                echo "WARNING: Could not find enough stock for DO #{$do->do_number}.\n";
            }
        }
    }
});

echo "Data fix complete.\n";
