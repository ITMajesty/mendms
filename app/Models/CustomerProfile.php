<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerProfile extends Model
{
    protected $fillable = [
        'user_id', 'drm_id', 'nama_pt', 'nik_nib', 'npwp', 'bidang_usaha',
        'alamat', 'kota', 'provinsi', 'top_hari',
        'brand_enerbion', 'brand_xinergy',
        'credit_limit_1', 'credit_limit_2', 'credit_limit_3',
        'target_perbulan_1', 'target_perbulan_2', 'target_perbulan_3',
        'kontak_owner_nama', 'kontak_owner_telp',
        'kontak_finance_nama', 'kontak_finance_telp',
        'kontak_purchasing_nama', 'kontak_purchasing_telp',
        'tier_enerbion_dc', 'tier_enerbion_mf', 'tier_xinergy_4w',
        'referensi_dari', 'status_tempat', 'lama_usaha', 'wilayah',
        'produk_on_hand', 'keterangan',
        'doc_foto_ktp', 'doc_foto_iab', 'doc_foto_get_contact',
        'doc_foto_gmaps', 'doc_foto_bersama_pemilik',
        'doc_foto_tampak_dalam', 'doc_foto_tampak_depan_dekat',
        'doc_foto_tampak_depan_jauh', 'doc_foto_tampak_samping',
        // Photo paths per document
        'foto_ktp_path', 'foto_nib_path', 'foto_get_contact_path',
        'foto_gmaps_path', 'foto_bersama_pemilik_path', 'foto_tampak_dalam_path',
        'foto_tampak_depan_dekat_path', 'foto_tampak_depan_jauh_path', 'foto_tampak_samping_path',
        // Approval chain
        'approved_by_manager_id', 'approved_by_director_id',
        'approved_at_manager', 'approved_at_director',
        'approved_by_operasional_id', 'approved_at_operasional',
        'approved_by_accounting_id', 'approved_at_accounting',
        'director_approval_notes', 'accounting_approval_notes',
        'status', 'revision', 'last_approved_data',
        'isActive'
    ];

    protected $casts = [
        'brand_enerbion'              => 'boolean',
        'brand_xinergy'               => 'boolean',
        'doc_foto_ktp'                => 'boolean',
        'doc_foto_iab'                => 'boolean',
        'doc_foto_get_contact'        => 'boolean',
        'doc_foto_gmaps'              => 'boolean',
        'doc_foto_bersama_pemilik'    => 'boolean',
        'doc_foto_tampak_dalam'       => 'boolean',
        'doc_foto_tampak_depan_dekat' => 'boolean',
        'doc_foto_tampak_depan_jauh'  => 'boolean',
        'doc_foto_tampak_samping'     => 'boolean',
        'credit_limit_1'              => 'decimal:2',
        'credit_limit_2'              => 'decimal:2',
        'credit_limit_3'              => 'decimal:2',
        'approved_at_manager'         => 'datetime',
        'approved_at_director'        => 'datetime',
        'approved_at_operasional'     => 'datetime',
        'approved_at_accounting'      => 'datetime',
        'last_approved_data'          => 'array',
        'isActive'                    => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function brands()
    {
        return $this->belongsToMany(Brand::class);
    }

    public function drm()
    {
        return $this->belongsTo(User::class, 'drm_id');
    }

    public function approvedByManager()
    {
        return $this->belongsTo(User::class, 'approved_by_manager_id');
    }

    public function approvedByDirector()
    {
        return $this->belongsTo(User::class, 'approved_by_director_id');
    }
}
