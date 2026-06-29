<?php

use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

DB::transaction(function() {
    echo "Starting Data Healing...\n";

    // 1. Fix SO-20260517-0001 (nico) -> Target: 100 Delivered, 10 Hold
    $so1 = DB::table('sales_orders')->where('so_number', 'SO-20260517-0001')->first();
    if ($so1) {
        // Delete ALL DOs for this SO first to start clean (WE WILL RE-CREATE THE DELIVERED ONE TOO TO BE SAFE)
        DB::table('delivery_orders')->where('sales_order_id', $so1->id)->delete();

        // A. Create the 100 unit DELIVERED DO (History)
        DB::table('delivery_orders')->insert([
            'do_number' => 'DO-20260517-DONE-100',
            'sales_order_id' => $so1->id,
            'customer_id' => $so1->customer_id,
            'qty_ready' => 100,
            'qty_hold' => 0,
            'status' => 'DELIVERED',
            'created_at' => '2026-05-17 00:00:01',
            'updated_at' => '2026-05-17 00:10:01',
        ]);

        // B. Create the 10 unit HOLD DO (Backorder)
        DB::table('delivery_orders')->insert([
            'do_number' => 'DO-20260517-BO-10',
            'sales_order_id' => $so1->id,
            'customer_id' => $so1->customer_id,
            'qty_ready' => 0,
            'qty_hold' => 10,
            'status' => 'HOLD',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('sales_orders')->where('id', $so1->id)->update([
            'fulfilled_qty' => 100,
            'hold_qty' => 10,
            'status' => 'APPROVED'
        ]);
        echo "Cleaned and Reset SO-0001 (nico) to 100 Delivered + 10 BO.\n";
    }

    // 2. Fix SO-20260517-0002 (halo) -> Target: 0 Delivered, 10 Hold
    $so2 = DB::table('sales_orders')->where('so_number', 'SO-20260517-0002')->first();
    if ($so2) {
        DB::table('delivery_orders')->where('sales_order_id', $so2->id)->delete();
        
        DB::table('delivery_orders')->insert([
            'do_number' => 'DO-' . now()->format('YmdHi') . '-FIX2',
            'sales_order_id' => $so2->id,
            'customer_id' => $so2->customer_id,
            'qty_ready' => 0,
            'qty_hold' => 10,
            'status' => 'HOLD',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('sales_orders')->where('id', $so2->id)->update([
            'fulfilled_qty' => 0,
            'hold_qty' => 10,
            'status' => 'APPROVED'
        ]);
        echo "Healed SO-0002 (halo).\n";
    }

    // 3. Clean up inventory_items (Release any reservations that don't match active DOs)
    $activeDoIds = DB::table('delivery_orders')->pluck('id');
    DB::table('inventory_items')
        ->whereNotNull('reserved_for_do_id')
        ->whereNotIn('reserved_for_do_id', $activeDoIds)
        ->update([
            'status' => 'AVAILABLE',
            'reserved_for_do_id' => null
        ]);
    
    echo "Inventory cleanup complete.\n";
});

echo "Data Healing Finished. Dashboard should be clean now.\n";
