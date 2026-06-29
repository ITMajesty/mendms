<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            // Invoice number from PT (e.g. INV/MEN/02164) - required when delivering
            $table->string('invoice_number')->nullable()->after('notes');
            // Optional proof: photo or PDF of the invoice
            $table->string('invoice_proof_path')->nullable()->after('invoice_number');
            // Delivery date (when DO is marked as delivered)
            $table->date('delivery_date')->nullable()->after('invoice_proof_path');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->dropColumn(['invoice_number', 'invoice_proof_path', 'delivery_date']);
        });
    }
};
