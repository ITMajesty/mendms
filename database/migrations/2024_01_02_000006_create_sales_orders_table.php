<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('so_number'); // Removed unique as SO can have multiple items
            $table->foreignId('customer_id')->constrained('users');
            $table->foreignId('requester_id')->constrained('users');
            $table->foreignId('product_id')->constrained();
            $table->integer('qty');
            $table->integer('fulfilled_qty')->default(0);
            $table->integer('hold_qty')->default(0);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('total_price', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('type')->default('formal'); // formal, freelance, per_distribusi
            $table->boolean('is_scrap')->default(false);
            $table->decimal('override_scrap_price', 15, 2)->nullable();
            $table->boolean('scrap_approved')->nullable();
            $table->foreignId('scrap_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scrap_approved_at')->nullable();
            $table->text('scrap_reject_reason')->nullable();
            $table->enum('status', ['PENDING', 'APPROVED', 'PICKING', 'DELIVERING', 'COMPLETED', 'CANCELLED'])->default('PENDING');
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_orders');
    }
};
