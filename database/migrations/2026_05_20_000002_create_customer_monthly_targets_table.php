<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('customer_monthly_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->integer('year');
            $table->integer('m1')->default(0);
            $table->integer('m2')->default(0);
            $table->integer('m3')->default(0);
            $table->integer('m4')->default(0);
            $table->integer('m5')->default(0);
            $table->integer('m6')->default(0);
            $table->integer('m7')->default(0);
            $table->integer('m8')->default(0);
            $table->integer('m9')->default(0);
            $table->integer('m10')->default(0);
            $table->integer('m11')->default(0);
            $table->integer('m12')->default(0);
            $table->timestamps();

            $table->unique(['customer_id', 'year']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('customer_monthly_targets');
    }
};
