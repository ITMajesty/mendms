<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

use Illuminate\Support\Facades\DB;

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$menus = DB::table('menus')->orderBy('order')->get();
echo "TOTAL MENUS: " . $menus->count() . "\n";
foreach ($menus as $m) {
    echo "- ID: {$m->id}, Name: {$m->name}, Order: {$m->order}\n";
}
