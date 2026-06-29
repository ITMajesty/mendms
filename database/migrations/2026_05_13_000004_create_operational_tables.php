<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('claim_goodwill_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('claims')->cascadeOnDelete();
            $table->foreignId('reviewed_by')->constrained('users');
            $table->enum('decision', ['approved','rejected']);
            $table->text('notes')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();
        });

        Schema::create('claim_replacements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('claims')->cascadeOnDelete();
            $table->foreignId('old_inventory_item_id')->constrained('inventory_items');
            $table->foreignId('new_inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
            $table->foreignId('processed_by')->constrained('users');
            $table->enum('status', ['pending','in_progress','completed'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('scrap_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('photo_batteries')->nullable();
            $table->string('photo_transfer')->nullable();
            $table->text('notes')->nullable();
            $table->text('reject_reason')->nullable();
            $table->string('status')->default('PENDING'); // PENDING, APPROVED, REJECTED
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('return_orders', function (Blueprint $table) {
            $table->id();
            $table->string('return_number')->unique();
            $table->foreignId('distributor_id')->constrained('users');
            $table->foreignId('product_id')->constrained();
            $table->integer('qty')->default(0);
            $table->text('reason')->nullable();
            $table->string('status')->default('PENDING'); // PENDING, APPROVED, REJECTED
            $table->foreignId('director_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('market_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drm_id')->constrained('users');
            $table->string('period'); // e.g. "2026-05"
            $table->decimal('target_sales', 15, 2)->default(0);
            $table->integer('target_customers')->nullable();
            $table->decimal('achieved_sales', 15, 2)->default(0);
            $table->integer('achieved_customers')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->unique(['drm_id', 'period']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_targets');
        Schema::dropIfExists('return_orders');
        Schema::dropIfExists('scrap_settlements');
        Schema::dropIfExists('claim_replacements');
        Schema::dropIfExists('claim_goodwill_reviews');
    }
};
