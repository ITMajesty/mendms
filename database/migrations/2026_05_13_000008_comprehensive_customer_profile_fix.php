<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Change status to string to avoid enum issues, and make business fields nullable
        Schema::table('customer_profiles', function (Blueprint $table) {
            $table->string('status')->default('DRAFT')->change();
            
            $table->decimal('credit_limit_1', 15, 2)->nullable()->default(0)->change();
            $table->decimal('credit_limit_2', 15, 2)->nullable()->default(0)->change();
            $table->decimal('credit_limit_3', 15, 2)->nullable()->default(0)->change();
            
            $table->integer('target_perbulan_1')->nullable()->default(0)->change();
            $table->integer('target_perbulan_2')->nullable()->default(0)->change();
            $table->integer('target_perbulan_3')->nullable()->default(0)->change();
            
            $table->integer('top_hari')->nullable()->default(0)->change();
        });
    }

    public function down(): void
    {
        // Revert back to enum if needed (but string is safer)
    }
};
