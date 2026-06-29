<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Delivery Orders
        Schema::create('delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->string('do_number'); // Removed ->unique() to allow multiple DO items grouped by DO number
            $table->foreignId('sales_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users');
            $table->integer('qty_ready')->default(0);
            $table->integer('qty_hold')->default(0);
            $table->enum('status', ['WAITING_APPROVAL', 'DRAFT', 'HOLD', 'DELIVERING', 'DELIVERED', 'CANCELLED'])->default('WAITING_APPROVAL');
            $table->text('notes')->nullable();
            $table->string('proof_delivery_path')->nullable();
            $table->string('proof_arrived_path')->nullable();
            $table->foreignId('assigned_warehouse_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });

        // Delivery Order Items
        Schema::create('delivery_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items');
            $table->timestamps();
        });

        // Stock Outs
        Schema::create('stock_outs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->string('type')->default('REGULAR'); // REGULAR, REPLACEMENT, SCRAP
            $table->integer('qty')->default(0);
            $table->foreignId('buyer_id')->constrained('users');
            $table->date('sold_date')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('invoice_prefix')->nullable();
            $table->integer('invoice_start_number')->nullable();
            $table->integer('invoice_end_number')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->text('notes')->nullable();
            $table->string('photo')->nullable();
            $table->timestamps();
        });

        // Stock Out Items
        Schema::create('stock_out_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_out_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items');
            $table->timestamps();
        });

        // Stock In Items
        Schema::create('stock_in_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_in_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
            $table->string('serial_number')->nullable();
            $table->integer('quantity')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_in_items');
        Schema::dropIfExists('stock_out_items');
        Schema::dropIfExists('stock_outs');
        Schema::dropIfExists('delivery_order_items');
        Schema::dropIfExists('delivery_orders');
    }
};
