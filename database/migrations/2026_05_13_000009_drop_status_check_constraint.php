<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Drop the check constraint that Postgres often creates for Enum columns
        // This is the root cause of the SQLSTATE[23514] Check violation
        if (config('database.default') === 'pgsql') {
            DB::statement('ALTER TABLE customer_profiles DROP CONSTRAINT IF EXISTS customer_profiles_status_check');
        }
    }

    public function down(): void
    {
        // No need to revert dropping a constraint
    }
};
