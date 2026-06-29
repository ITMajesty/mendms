<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Change status column from ENUM to STRING to allow custom statuses
        if (config('database.default') === 'pgsql') {
            DB::statement('ALTER TABLE customer_profiles ALTER COLUMN status TYPE VARCHAR(255)');
            DB::statement('ALTER TABLE customer_profiles ALTER COLUMN status SET DEFAULT \'DRAFT\'');
        } else {
            Schema::table('customer_profiles', function (Blueprint $table) {
                $table->string('status')->default('DRAFT')->change();
            });
        }
    }

    public function down(): void
    {
        // No easy way to revert to enum without knowing all values, so we keep it as string
    }
};
