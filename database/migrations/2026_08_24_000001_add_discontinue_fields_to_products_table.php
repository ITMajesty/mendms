<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('status', 20)->default('ACTIVE')->index()->after('brand');
            $table->timestamp('discontinued_at')->nullable()->after('status');
            $table->unsignedBigInteger('discontinued_by')->nullable()->after('discontinued_at');
            $table->text('discontinued_reason')->nullable()->after('discontinued_by');

            $table->index('discontinued_by');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['discontinued_by']);
            $table->dropColumn(['status', 'discontinued_at', 'discontinued_by', 'discontinued_reason']);
        });
    }
};
