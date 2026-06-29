<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users'); // DDM who created
            $table->foreignId('drm_id')->nullable()->constrained('users')->nullOnDelete();
            
            // Basic Info
            $table->string('customer_code')->nullable()->unique();
            $table->string('nama_pt')->nullable();
            $table->string('company_name')->nullable();
            $table->string('owner_name')->nullable();
            $table->string('nik_nib')->nullable();
            $table->string('npwp')->nullable();
            $table->string('bidang_usaha')->nullable();
            $table->text('alamat')->nullable();
            $table->text('address')->nullable();
            $table->string('kota')->nullable();
            $table->string('city')->nullable();
            $table->string('provinsi')->nullable();
            $table->string('province')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            
            // Business Details
            $table->integer('top_hari')->default(0);
            $table->boolean('brand_enerbion')->default(false);
            $table->boolean('brand_xinergy')->default(false);
            
            $table->decimal('credit_limit_1', 15, 2)->default(0);
            $table->decimal('credit_limit_2', 15, 2)->default(0);
            $table->decimal('credit_limit_3', 15, 2)->default(0);
            
            $table->integer('target_perbulan_1')->default(0);
            $table->integer('target_perbulan_2')->default(0);
            $table->integer('target_perbulan_3')->default(0);
            
            // Contacts
            $table->string('kontak_owner_nama')->nullable();
            $table->string('kontak_owner_telp')->nullable();
            $table->string('kontak_finance_nama')->nullable();
            $table->string('kontak_finance_telp')->nullable();
            $table->string('kontak_purchasing_nama')->nullable();
            $table->string('kontak_purchasing_telp')->nullable();
            
            // Tiers
            $table->string('tier_enerbion_dc')->nullable();
            $table->string('tier_enerbion_mf')->nullable();
            $table->string('tier_xinergy_4w')->nullable();
            
            // Survey Info
            $table->string('referensi_dari')->nullable();
            $table->string('status_tempat')->nullable();
            $table->string('lama_usaha')->nullable();
            $table->string('wilayah')->nullable();
            $table->text('produk_on_hand')->nullable();
            $table->text('keterangan')->nullable();
            
            // Checklist Dokumen
            $table->boolean('doc_foto_ktp')->default(false);
            $table->boolean('doc_foto_iab')->default(false);
            $table->boolean('doc_foto_get_contact')->default(false);
            $table->boolean('doc_foto_gmaps')->default(false);
            $table->boolean('doc_foto_bersama_pemilik')->default(false);
            $table->boolean('doc_foto_tampak_dalam')->default(false);
            $table->boolean('doc_foto_tampak_depan_dekat')->default(false);
            $table->boolean('doc_foto_tampak_depan_jauh')->default(false);
            $table->boolean('doc_foto_tampak_samping')->default(false);
            
            // File Paths
            $table->string('foto_ktp_path')->nullable();
            $table->string('foto_nib_path')->nullable();
            $table->string('foto_get_contact_path')->nullable();
            $table->string('foto_gmaps_path')->nullable();
            $table->string('foto_bersama_pemilik_path')->nullable();
            $table->string('foto_tampak_dalam_path')->nullable();
            $table->string('foto_tampak_depan_dekat_path')->nullable();
            $table->string('foto_tampak_depan_jauh_path')->nullable();
            $table->string('foto_tampak_samping_path')->nullable();

            // Status & Approval
            $table->enum('status', [
                'draft','submitted','ddm_approved',
                'operational_review','operational_rejected',
                'accounting_review','accounting_rejected',
                'director_review','director_rejected',
                'approved','returned_to_ddm','locked'
            ])->default('draft');
            
            $table->foreignId('approved_by_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at_manager')->nullable();
            $table->foreignId('approved_by_director_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at_director')->nullable();
            $table->foreignId('approved_by_operasional_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at_operasional')->nullable();
            $table->foreignId('approved_by_accounting_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at_accounting')->nullable();
            
            $table->text('director_approval_notes')->nullable();
            $table->text('accounting_approval_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->integer('revision')->default(0);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });

        Schema::create('customer_drm_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('drm_id')->constrained('users');
            $table->foreignId('assigned_by')->constrained('users');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customer_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users');
            $table->string('field_name');
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->text('reason')->nullable();
            $table->enum('status', ['pending','approved','rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_change_requests');
        Schema::dropIfExists('customer_drm_assignments');
        Schema::dropIfExists('customer_profiles');
    }
};
