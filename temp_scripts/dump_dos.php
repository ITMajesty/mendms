<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$dos = Illuminate\Support\Facades\DB::table('delivery_orders')->get();
foreach ($dos as $do) {
    echo "DO ID: {$do->id} | DO_NUM: {$do->do_number} | SO_ID: {$do->sales_order_id} | READY: {$do->qty_ready} | HOLD: {$do->qty_hold} | STATUS: {$do->status}\n";
}
