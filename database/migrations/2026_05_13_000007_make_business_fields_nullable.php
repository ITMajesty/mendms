<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('customer_profiles', function (Blueprint $table) {
            $table->decimal('credit_limit_1', 15, 2)->nullable()->change();
            $table->decimal('credit_limit_2', 15, 2)->nullable()->change();
            $table->decimal('credit_limit_3', 15, 2)->nullable()->change();
            $table->integer('target_perbulan_1')->nullable()->change();
            $table->integer('target_perbulan_2')->nullable()->change();
            $table->integer('target_perbulan_3')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('customer_profiles', function (Blueprint $table) {
            $table->decimal('credit_limit_1', 15, 2)->nullable(false)->default(0)->change();
            $table->decimal('credit_limit_2', 15, 2)->nullable(false)->default(0)->change();
            $table->decimal('credit_limit_3', 15, 2)->nullable(false)->default(0)->change();
            $table->integer('target_perbulan_1')->nullable(false)->default(0)->change();
            $table->integer('target_perbulan_2')->nullable(false)->default(0)->change();
            $table->integer('target_perbulan_3')->nullable(false)->default(0)->change();
        });
    }
};
