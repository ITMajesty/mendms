<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Safe drop for delivery_orders.do_number unique constraint
        try {
            Schema::table('delivery_orders', function (Blueprint $table) {
                $table->dropUnique('delivery_orders_do_number_unique');
            });
        } catch (\Throwable $e) {
            // Constraint might not exist or already dropped
        }

        // Safe drop for sales_orders.so_number unique constraint
        try {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->dropUnique('sales_orders_so_number_unique');
            });
        } catch (\Throwable $e) {
            // Constraint might not exist or already dropped
        }

        // Safe drop for purchase_orders.po_number unique constraint
        try {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->dropUnique('purchase_orders_po_number_unique');
            });
        } catch (\Throwable $e) {
            // Constraint might not exist or already dropped
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No rollback is safe or needed since business logic requires these to not be unique
    }
};
