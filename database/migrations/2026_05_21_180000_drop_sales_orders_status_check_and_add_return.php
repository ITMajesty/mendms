<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Drop the check constraint that limits sales_orders.status values
        // The constraint was created by the original enum() definition and prevents 'RETURN' status
        DB::statement("ALTER TABLE sales_orders DROP CONSTRAINT IF EXISTS sales_orders_status_check");

        // Also change the column to a plain varchar so any string status is allowed
        DB::statement("ALTER TABLE sales_orders ALTER COLUMN status TYPE varchar(50)");

        // Make sure there's a safe default still in place
        DB::statement("ALTER TABLE sales_orders ALTER COLUMN status SET DEFAULT 'PENDING'");
    }

    public function down(): void
    {
        // Restore the original constraint (without RETURN, as it was originally)
        DB::statement("ALTER TABLE sales_orders ADD CONSTRAINT sales_orders_status_check 
            CHECK (status IN ('PENDING','APPROVED','PICKING','DELIVERING','COMPLETED','CANCELLED','RETURN'))");
    }
};
