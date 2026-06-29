<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_outs', function (Blueprint $table) {
            // External invoice number (e.g. INV/MEN/02164 from PT's system)
            $table->string('invoice_number_external')->nullable()->after('notes');
            // DO number reference for reverse-lookup
            $table->string('do_number')->nullable()->after('invoice_number_external');
        });
    }

    public function down(): void
    {
        Schema::table('stock_outs', function (Blueprint $table) {
            $table->dropColumn(['invoice_number_external', 'do_number']);
        });
    }
};
