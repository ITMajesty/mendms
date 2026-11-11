<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('brand_customer_profile');

        Schema::create('brand_customer_profile', function (Blueprint $table) {
            $table->unsignedBigInteger('brand_id');
            $table->unsignedBigInteger('customer_profile_id');
            $table->primary(['brand_id', 'customer_profile_id']);

            // FK to brands (has proper PK). customer_profiles.id has NO primary key
            // in this legacy schema, so we only add an index (no FK constraint).
            $table->foreign('brand_id')
                ->references('id')
                ->on('brands')
                ->cascadeOnDelete();
            $table->index('customer_profile_id');
        });

        $enerbionId = DB::table('brands')->where('name', 'Enerbion')->value('id');
        $xinergyId  = DB::table('brands')->where('name', 'Xinergy')->value('id');

        $rows = [];
        DB::table('customer_profiles')->select('id', 'brand_enerbion', 'brand_xinergy')->orderBy('id')->chunkById(500, function ($profiles) use ($enerbionId, $xinergyId, &$rows) {
            foreach ($profiles as $p) {
                if ($p->brand_enerbion && $enerbionId) $rows[] = ['brand_id' => $enerbionId, 'customer_profile_id' => $p->id];
                if ($p->brand_xinergy && $xinergyId)  $rows[] = ['brand_id' => $xinergyId, 'customer_profile_id' => $p->id];
            }
        });
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('brand_customer_profile')->insert($chunk);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_customer_profile');
    }
};