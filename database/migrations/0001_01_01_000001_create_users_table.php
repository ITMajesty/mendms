<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', [
                'developer',
                'superadmin',
                'direktur',
                'admin_accounting',
                'warehouse',
                'DDM',
                'DRM',
                'operasional',
                'customer',
            ])->default('customer');
            $table->boolean('is_active')->default(true);
            $table->string('phone')->nullable();
            $table->string('customer_code')->nullable()->unique();
            $table->unsignedBigInteger('area_id')->nullable(); // FK to areas, no constraint to avoid order issue
            $table->string('photo_path')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
