<?php

use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$soNumber = 'SO-20260517-0001';

$so = DB::table('sales_orders')->where('so_number', $soNumber)->first();

if ($so) {
    // Kembalikan DO yang qty-nya 100 menjadi DELIVERED
    $updated = DB::table('delivery_orders')
        ->where('sales_order_id', $so->id)
        ->where('qty_ready', 100)
        ->update(['status' => 'DELIVERED', 'updated_at' => now()]);

    if ($updated) {
        echo "Berhasil! DO dengan qty 100 untuk {$soNumber} telah dikembalikan ke status DELIVERED.\n";
    } else {
        echo "Tidak ada DO dengan qty 100 yang ditemukan untuk {$soNumber}.\n";
    }
} else {
    echo "SO {$soNumber} tidak ditemukan.\n";
}
