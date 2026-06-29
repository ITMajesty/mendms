<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_profiles', function (Blueprint $column) {
            $column->json('last_approved_data')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('customer_profiles', function (Blueprint $column) {
            $column->dropColumn('last_approved_data');
        });
    }
};
