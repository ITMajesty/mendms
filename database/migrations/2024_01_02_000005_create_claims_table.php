<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_number')->unique();
            $table->foreignId('inventory_item_id')->constrained('inventory_items');
            $table->foreignId('product_id')->constrained();
            $table->foreignId('claimant_id')->constrained('users');
            $table->string('status')->default('PENDING');
            $table->text('reason')->nullable();
            $table->string('photo_path')->nullable();
            $table->text('decline_reason')->nullable();
            $table->text('admin_notes')->nullable();
            $table->text('director_notes')->nullable();
            $table->text('manager_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('director_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('director_reviewed_at')->nullable();
            $table->foreignId('manager_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('replacement_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claims');
    }
};
