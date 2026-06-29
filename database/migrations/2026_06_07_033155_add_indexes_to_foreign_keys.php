<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->index('replacement_for_item_id');
            $table->index('product_id');
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->index('inventory_item_id');
            $table->index('replacement_item_id');
            $table->index('product_id');
        });

        Schema::table('stock_out_items', function (Blueprint $table) {
            $table->index('inventory_item_id');
        });

        Schema::table('delivery_order_items', function (Blueprint $table) {
            $table->index('inventory_item_id');
        });

        Schema::table('stock_in_items', function (Blueprint $table) {
            $table->index('inventory_item_id');
            $table->index('product_id');
        });

        Schema::table('claim_replacements', function (Blueprint $table) {
            $table->index('old_inventory_item_id');
            $table->index('new_inventory_item_id');
        });

        Schema::table('stock_ins', function (Blueprint $table) {
            $table->index('product_id');
        });

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->index('product_id');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->index('product_id');
        });

        Schema::table('stock_outs', function (Blueprint $table) {
            $table->index('product_id');
        });

        Schema::table('return_orders', function (Blueprint $table) {
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropIndex(['replacement_for_item_id']);
            $table->dropIndex(['product_id']);
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->dropIndex(['inventory_item_id']);
            $table->dropIndex(['replacement_item_id']);
            $table->dropIndex(['product_id']);
        });

        Schema::table('stock_out_items', function (Blueprint $table) {
            $table->dropIndex(['inventory_item_id']);
        });

        Schema::table('delivery_order_items', function (Blueprint $table) {
            $table->dropIndex(['inventory_item_id']);
        });

        Schema::table('stock_in_items', function (Blueprint $table) {
            $table->dropIndex(['inventory_item_id']);
            $table->dropIndex(['product_id']);
        });

        Schema::table('claim_replacements', function (Blueprint $table) {
            $table->dropIndex(['old_inventory_item_id']);
            $table->dropIndex(['new_inventory_item_id']);
        });

        Schema::table('stock_ins', function (Blueprint $table) {
            $table->dropIndex(['product_id']);
        });

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropIndex(['product_id']);
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropIndex(['product_id']);
        });

        Schema::table('stock_outs', function (Blueprint $table) {
            $table->dropIndex(['product_id']);
        });

        Schema::table('return_orders', function (Blueprint $table) {
            $table->dropIndex(['product_id']);
        });
    }
};
