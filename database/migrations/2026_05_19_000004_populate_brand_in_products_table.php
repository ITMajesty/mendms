<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Populate brand based on product name if it's currently null or empty
        DB::table('products')->whereNull('brand')->orWhere('brand', '')->chunkById(100, function ($products) {
            foreach ($products as $product) {
                $brand = 'Lainnya';
                if (stripos($product->name, 'ENERBION') !== false) {
                    $brand = 'Enerbion';
                } elseif (stripos($product->name, 'XINERGY') !== false) {
                    $brand = 'Xinergy';
                }
                
                DB::table('products')->where('id', $product->id)->update(['brand' => $brand]);
            }
        });
    }

    public function down(): void
    {
        // No need to revert since it's just data population, but we can clear brands if needed
    }
};
