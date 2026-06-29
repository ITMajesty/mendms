<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('return_orders', function (Blueprint $table) {
            // Operasional review step
            $table->foreignId('operasional_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('operasional_reviewed_at')->nullable();
            // Link to the auto-generated StockIn when director approves
            $table->foreignId('stock_in_id')->nullable()->constrained('stock_ins')->nullOnDelete();
            // Serial numbers of the returned items (JSON)
            $table->json('serial_numbers')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('return_orders', function (Blueprint $table) {
            $table->dropForeignIdFor(\App\Models\User::class, 'operasional_reviewed_by');
            $table->dropColumn('operasional_reviewed_at');
            $table->dropForeignIdFor(\App\Models\StockIn::class, 'stock_in_id');
            $table->dropColumn('serial_numbers');
        });
    }
};
