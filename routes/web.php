<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dev-fix', function () {
    try {
        \Illuminate\Support\Facades\DB::statement('ALTER TABLE delivery_orders DROP CONSTRAINT IF EXISTS delivery_orders_do_number_unique');
    } catch (\Throwable $e) {}
    try {
        \Illuminate\Support\Facades\DB::statement('DROP INDEX IF EXISTS delivery_orders_do_number_unique');
    } catch (\Throwable $e) {}
    return 'Done.';
});
