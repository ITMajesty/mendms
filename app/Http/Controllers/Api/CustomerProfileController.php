<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerProfile;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerProfileController extends Controller
{
    /**
     * GET /customers/{user}/profile
     */
    public function show(User $user)
    {
        $profile = $user->customerProfile()
            ->with(['approvedByManager', 'approvedByDirector', 'brands'])
            ->first();

        return response()->json([
            'user'    => array_merge($user->only(['id', 'name', 'email', 'role', 'customer_code', 'approval_status', 'phone']), [
                'area_ids' => $user->areas->pluck('id')->toArray()
            ]),
            'profile' => $profile,
        ]);
    }

    /**
     * POST /customers/{user}/profile
     * DRM/DDM submits profile → status: PENDING_DDM
     */
    public function store(Request $request, User $user)
    {
        $data = $request->validate([
            'drm_id'                      => 'required|exists:users,id',
            'nama_pt'                     => 'nullable|string|max:255',
            'nik_nib'                     => 'nullable|string|max:50',
            'npwp'                        => 'nullable|string|max:50',
            'bidang_usaha'                => 'nullable|string|max:255',
            'alamat'                      => 'nullable|string',
            'kota'                        => 'nullable|string|max:100',
            'provinsi'                    => 'nullable|string|max:100',
            'top_hari'                    => 'nullable',
            'brand_enerbion'              => 'boolean',
            'brand_xinergy'               => 'boolean',
            'brand_ids'                   => 'nullable|array',
            'brand_ids.*'                 => 'exists:brands,id',
            'credit_limit_1'              => 'nullable|numeric',
            'credit_limit_2'              => 'nullable|numeric',
            'credit_limit_3'              => 'nullable|numeric',
            'target_perbulan_1'           => 'nullable|integer',
            'target_perbulan_2'           => 'nullable|integer',
            'target_perbulan_3'           => 'nullable|integer',
            'kontak_owner_nama'           => 'nullable|string|max:255',
            'kontak_owner_telp'           => 'nullable|string|max:50',
            'kontak_finance_nama'         => 'nullable|string|max:255',
            'kontak_finance_telp'         => 'nullable|string|max:50',
            'kontak_purchasing_nama'      => 'nullable|string|max:255',
            'kontak_purchasing_telp'      => 'nullable|string|max:50',
            'tier_enerbion_dc'            => 'nullable|string|max:10',
            'tier_enerbion_mf'            => 'nullable|string|max:10',
            'tier_xinergy_4w'             => 'nullable|string|max:10',
            'referensi_dari'              => 'nullable|string|max:255',
            'status_tempat'               => 'nullable|string|max:50',
            'lama_usaha'                  => 'nullable|string|max:50',
            'wilayah'                     => 'nullable|string|max:100',
            'produk_on_hand'              => 'nullable|string',
            'keterangan'                  => 'nullable|string',
            // Document checkboxes
            'doc_foto_ktp'                => 'boolean',
            'doc_foto_iab'                => 'boolean',
            'doc_foto_get_contact'        => 'boolean',
            'doc_foto_gmaps'              => 'boolean',
            'doc_foto_bersama_pemilik'    => 'boolean',
            'doc_foto_tampak_dalam'       => 'boolean',
            'doc_foto_tampak_depan_dekat' => 'boolean',
            'doc_foto_tampak_depan_jauh'  => 'boolean',
            'doc_foto_tampak_samping'     => 'boolean',
            'isActive'                    => 'sometimes|boolean',
        ]);

        // Handle photo uploads for each document
        $photoFields = [
            'foto_ktp'               => 'foto_ktp_path',
            'foto_nib'               => 'foto_nib_path',
            'foto_get_contact'       => 'foto_get_contact_path',
            'foto_gmaps'             => 'foto_gmaps_path',
            'foto_bersama_pemilik'   => 'foto_bersama_pemilik_path',
            'foto_tampak_dalam'      => 'foto_tampak_dalam_path',
            'foto_tampak_depan_dekat'=> 'foto_tampak_depan_dekat_path',
            'foto_tampak_depan_jauh' => 'foto_tampak_depan_jauh_path',
            'foto_tampak_samping'    => 'foto_tampak_samping_path',
        ];

        foreach ($photoFields as $inputKey => $dbColumn) {
            if ($request->hasFile($inputKey)) {
                $request->validate([
                    $inputKey => 'image|max:2048'
                ]);
                $data[$dbColumn] = $request->file($inputKey)->store("customer-docs/{$user->id}", 'public');
            }
        }

        $existingProfile = $user->customerProfile;

        // Ensure all numeric fields are handled safely
        $data['top_hari']          = (int) ($request->top_hari ?? 0);
        $data['credit_limit_1']    = (float) ($request->credit_limit_1 ?? 0);
        $data['credit_limit_2']    = (float) ($request->credit_limit_2 ?? 0);
        $data['credit_limit_3']    = (float) ($request->credit_limit_3 ?? 0);
        $data['target_perbulan_1'] = (int) ($request->target_perbulan_1 ?? 0);
        $data['target_perbulan_2'] = (int) ($request->target_perbulan_2 ?? 0);
        $data['target_perbulan_3'] = (int) ($request->target_perbulan_3 ?? 0);

        // Initial status for submission: starts with DDM approval
        $status = 'PENDING_DDM';

        if ($existingProfile) {
            $data['status']                   = $status;
            $data['revision']                 = ($existingProfile->revision ?? 1) + 1;
            $data['approved_by_manager_id']   = null;
            $data['approved_by_director_id']  = null;
            $data['approved_by_operasional_id'] = null;
            $data['approved_by_accounting_id'] = null;
            $data['approved_at_manager']      = null;
            $data['approved_at_director']     = null;
            $data['approved_at_operasional']  = null;
            $data['approved_at_accounting']   = null;
            $existingProfile->update($data);
            $profile = $existingProfile->fresh();
        } else {
            $data['user_id'] = $user->id;
            $data['status']  = $status;
            $profile = CustomerProfile::create($data);
        }

        $user->update(['approval_status' => $status]);

        // Brand assignment: prefer brand_ids (pivot), fallback to legacy booleans.
        if ($request->has('brand_ids')) {
            $brandIds = is_array($request->brand_ids)
                ? array_map('intval', $request->brand_ids)
                : array_map('intval', explode(',', (string) $request->brand_ids));
            $profile->brands()->sync($brandIds);

            // Keep legacy boolean columns in sync so older readers still work
            $data['brand_enerbion'] = in_array(\App\Models\Brand::where('name', 'Enerbion')->value('id'), $brandIds);
            $data['brand_xinergy']  = in_array(\App\Models\Brand::where('name', 'Xinergy')->value('id'), $brandIds);
            $profile->update($data);
        } elseif ($request->has('brand_enerbion') || $request->has('brand_xinergy')) {
            $ids = [];
            if ($request->boolean('brand_enerbion')) $ids[] = \App\Models\Brand::where('name', 'Enerbion')->value('id');
            if ($request->boolean('brand_xinergy'))  $ids[] = \App\Models\Brand::where('name', 'Xinergy')->value('id');
            $profile->brands()->sync(array_values(array_filter($ids)));
        }

        // Sync areas if provided
        if ($request->has('area_ids')) {
            $areaIds = is_array($request->area_ids) ? $request->area_ids : explode(',', $request->area_ids);
            $user->areas()->sync($areaIds);

            // Also update the primary area_id for backward compatibility
            if (!empty($areaIds)) {
                $user->update(['area_id' => $areaIds[0]]);
            }
        }

        // Record Audit Log
        \App\Models\AuditLog::record(
            'created', 'Customers',
            "Submit profil customer baru: {$user->name}",
            [], $profile->toArray(), $user->id
        );

        // Notify Operasional users
        $operasionalUsers = User::where('role', 'operasional')->get();
        foreach ($operasionalUsers as $op) {
            Notification::send($op->id, 'customer_profile_submitted', 'Profil Customer Baru',
                "Profil customer {$user->name} menunggu persetujuan Operasional.",
                ['user_id' => $user->id]
            );
        }

        return response()->json([
            'message' => 'Profil berhasil disimpan dan dikirim ke Operasional untuk persetujuan.',
            'profile' => $profile,
        ], 201);
    }

    //Toggle Cust
    public function toggleActive(User $user)
    {
        $customer = CustomerProfile::where('user_id', $user->id)->first();

        if (!$customer) {
            return response()->json([
                'message' => 'Customer profile tidak ditemukan'
            ], 404);
        }

        $customer->update([
            'isActive' => !$customer->isActive
        ]);

        return response()->json([
            'message' => $customer->isActive
                ? 'Customer diaktifkan'
                : 'Customer dinonaktifkan'
        ]);
    }

    /**
     * PUT /customers/{user}/approve-ddm
     * DDM approves → escalates to Operasional (admin role)
     */
    public function approveDdm(Request $request, User $user)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'notes'  => 'nullable|string',
        ]);

        $profile = $user->customerProfile;
        if (!$profile) {
            $profile = CustomerProfile::create([
                'user_id' => $user->id,
                'status'  => 'PENDING_DDM',
                'nama_pt' => $user->name,
            ]);
        }

        if ($profile->status !== 'PENDING_DDM') {
            return response()->json(['message' => 'Profil tidak dalam status PENDING_DDM.'], 422);
        }

        if ($request->action === 'approve') {
            $profile->update([
                'status'                => 'PENDING_OPERASIONAL',
                'approved_by_manager_id' => $request->user()->id,
                'approved_at_manager'   => now(),
            ]);

            $user->update(['approval_status' => 'PENDING_OPERASIONAL']);

            \App\Models\AuditLog::record(
                'updated', 'Customers',
                "DDM menyetujui profil customer: {$user->name}",
                ['status' => 'PENDING_DDM'], ['status' => 'PENDING_OPERASIONAL'], $user->id
            );

            // Notify Operasional
            $operasionalUsers = User::where('role', 'operasional')->get();
            foreach ($operasionalUsers as $op) {
                Notification::send($op->id, 'customer_profile_ddm_approved', 'Profil Customer Disetujui DDM',
                    "Profil customer {$user->name} menunggu persetujuan Operasional.",
                    ['user_id' => $user->id]
                );
            }

            return response()->json([
                'message' => 'Disetujui DDM. Menunggu persetujuan Operasional.',
                'profile' => $profile->fresh(),
            ]);
        } else {
            // REJECT
            $profile = $this->rollbackProfile($profile, $request->notes);

            // Notify Submitter (DRM)
            if ($profile->drm_id) {
                Notification::send($profile->drm_id, 'customer_profile_ddm_rejected', 'Profil Customer Ditolak DDM',
                    "Profil customer {$user->name} ditolak oleh DDM. Catatan: {$request->notes}",
                    ['user_id' => $user->id]
                );
            }

            return response()->json([
                'message' => 'Ditolak DDM. Profil dikembalikan ke Draft.',
                'profile' => $profile->fresh(),
            ]);
        }
    }

    /**
     * PUT /customers/{user}/approve-operasional
     * Operasional approves → escalates to Admin Accounting
     */
    public function approveOperasional(Request $request, User $user)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'notes'  => 'nullable|string',
        ]);

        $profile = $user->customerProfile;
        if (!$profile || $profile->status !== 'PENDING_OPERASIONAL') {
            return response()->json(['message' => 'Profil tidak dalam status PENDING_OPERASIONAL.'], 422);
        }

        if ($request->action === 'approve') {
            $profile->update([
                'status'                       => 'PENDING_ACCOUNTING',
                'approved_by_operasional_id'   => $request->user()->id,
                'approved_at_operasional'      => now(),
            ]);

            $user->update(['approval_status' => 'PENDING_ACCOUNTING']);

            \App\Models\AuditLog::record(
                'updated', 'Customers',
                "Operasional menyetujui profil customer: {$user->name}",
                ['status' => 'PENDING_OPERASIONAL'], ['status' => 'PENDING_ACCOUNTING'], $user->id
            );

            $accountingUsers = User::where('role', 'admin_accounting')->get();
            foreach ($accountingUsers as $acc) {
                Notification::send($acc->id, 'customer_profile_operasional_approved', 'Profil Customer Disetujui Operasional',
                    "Profil customer {$user->name} menunggu persetujuan Admin Accounting.",
                    ['user_id' => $user->id]
                );
            }

            return response()->json([
                'message' => 'Disetujui Operasional. Menunggu persetujuan Admin Accounting.',
                'profile' => $profile->fresh(),
            ]);
        } else {
            // Rollback
            $profile = $this->rollbackProfile($profile, $request->notes);

            // Notify DRM (assigned to profile) + DDM
            $notifyIds = array_filter([$profile->drm_id, ...User::where('role', 'DDM')->pluck('id')->toArray()]);
            foreach (array_unique($notifyIds) as $uid) {
                Notification::send($uid, 'customer_profile_rejected', 'Perubahan Profil Ditolak',
                    "Perubahan profil customer {$user->name} ditolak oleh Operasional. Catatan: {$request->notes}",
                    ['user_id' => $user->id]
                );
            }

            return response()->json([
                'message' => $profile->last_approved_data
                    ? 'Profil ditolak Operasional. Data dikembalikan ke versi terakhir yang disetujui.'
                    : 'Profil ditolak Operasional. Silakan revisi.',
                'profile' => $profile,
            ]);
        }
    }

    /**
     * PUT /customers/{user}/approve-accounting
     * Admin Accounting approves → escalates to Direktur
     */
    public function approveAccounting(Request $request, User $user)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'notes'  => 'nullable|string',
        ]);

        $profile = $user->customerProfile;
        if (!$profile || $profile->status !== 'PENDING_ACCOUNTING') {
            return response()->json(['message' => 'Profil tidak dalam status PENDING_ACCOUNTING.'], 422);
        }

        if ($request->action === 'approve') {
            $profile->update([
                'status'                    => 'PENDING_DIRECTOR',
                'approved_by_accounting_id' => $request->user()->id,
                'approved_at_accounting'    => now(),
            ]);

            $user->update(['approval_status' => 'PENDING_DIRECTOR']);

            \App\Models\AuditLog::record(
                'updated', 'Customers',
                "Accounting menyetujui profil customer: {$user->name}",
                ['status' => 'PENDING_ACCOUNTING'], ['status' => 'PENDING_DIRECTOR'], $user->id
            );

            $directors = User::where('role', 'direktur')->get();
            foreach ($directors as $dir) {
                Notification::send($dir->id, 'customer_profile_accounting_approved', 'Profil Customer Disetujui Accounting',
                    "Profil customer {$user->name} menunggu persetujuan Direktur.",
                    ['user_id' => $user->id]
                );
            }

            return response()->json([
                'message' => 'Disetujui Admin Accounting. Menunggu persetujuan Direktur.',
                'profile' => $profile->fresh(),
            ]);
        } else {
            // Rollback
            $profile = $this->rollbackProfile($profile, $request->notes);

            // Notify DRM + DDM
            $notifyIds = array_filter([$profile->drm_id, ...User::where('role', 'DDM')->pluck('id')->toArray()]);
            foreach (array_unique($notifyIds) as $uid) {
                Notification::send($uid, 'customer_profile_rejected', 'Perubahan Profil Ditolak',
                    "Perubahan profil customer {$user->name} ditolak oleh Admin Accounting. Catatan: {$request->notes}",
                    ['user_id' => $user->id]
                );
            }

            return response()->json([
                'message' => $profile->last_approved_data
                    ? 'Profil ditolak Accounting. Data dikembalikan ke versi terakhir yang disetujui.'
                    : 'Profil ditolak Accounting. Silakan revisi.',
                'profile' => $profile,
            ]);
        }
    }

    /**
     * PUT /customers/{user}/approve-manager  (kept for backward compat — now acts as DDM step)
     */
    public function approveManager(Request $request, User $user)
    {
        return $this->approveDdm($request, $user);
    }

    /**
     * PUT /customers/{user}/approve-director
     * Direktur final approval → generates CUST-xxx code
     */
    public function approveDirector(Request $request, User $user)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'notes'  => 'nullable|string',
        ]);

        $profile = $user->customerProfile;
        if (!$profile || $profile->status !== 'PENDING_DIRECTOR') {
            return response()->json(['message' => 'Profil tidak dalam status PENDING_DIRECTOR.'], 422);
        }

        if ($request->action === 'approve') {
            $customerCode = $user->customer_code ?: User::generateCustomerCode();

            $profile->update([
                'status'                  => 'APPROVED',
                'approved_by_director_id' => $request->user()->id,
                'approved_at_director'    => now(),
                'director_approval_notes' => $request->notes,
            ]);

            // Save Snapshot of Approved Data
            $snapshot = $profile->fresh()->toArray();
            $snapshot['area_ids'] = $user->areas()->pluck('areas.id')->toArray();
            $profile->update(['last_approved_data' => $snapshot]);

            $user->update([
                'approval_status' => 'ACTIVE',
                'customer_code'   => $customerCode,
                'is_active'       => true,
                'name'            => $profile->nama_pt,
            ]);

            // Record Audit Log
            \App\Models\AuditLog::record(
                'updated', 'Customers',
                "Direktur menyetujui (FINAL) profil customer: {$user->name}. Kode: {$customerCode}",
                ['status' => 'PENDING_DIRECTOR'], ['status' => 'ACTIVE', 'customer_code' => $customerCode], $user->id
            );

            // Notify DRM + DDM
            User::whereIn('role', ['DRM', 'DDM'])->get()->each(function ($s) use ($user, $customerCode) {
                Notification::send($s->id, 'customer_approved', 'Customer Diaktifkan',
                    "Customer {$user->name} telah disetujui Direktur. Kode: {$customerCode}",
                    ['user_id' => $user->id, 'customer_code' => $customerCode]
                );
            });

            return response()->json([
                'message'       => "Customer disetujui. Kode Customer: {$customerCode}",
                'customer_code' => $customerCode,
                'profile'       => $profile->fresh(),
            ]);
        } else {
            // Reject: reset to DRAFT
            // Rollback
            $profile = $this->rollbackProfile($profile, $request->notes);

            // Notify DRM + DDM
            $notifyIds = array_filter([$profile->drm_id, ...User::where('role', 'DDM')->pluck('id')->toArray()]);
            foreach (array_unique($notifyIds) as $uid) {
                Notification::send($uid, 'customer_profile_rejected', 'Perubahan Profil Ditolak',
                    "Perubahan profil customer {$user->name} ditolak oleh Direktur. Catatan: {$request->notes}",
                    ['user_id' => $user->id]
                );
            }

            return response()->json([
                'message' => $profile->last_approved_data
                    ? 'Profil ditolak Direktur. Data dikembalikan ke versi terakhir yang disetujui.'
                    : 'Profil ditolak Direktur. Silakan revisi.',
                'profile' => $profile,
            ]);
        }
    }

    /**
     * Revert profile data to last approved snapshot
     */
    private function rollbackProfile(CustomerProfile $profile, $notes = null)
    {
        if (!$profile->last_approved_data) {
            $profile->update([
                'status'           => 'DRAFT',
                'rejection_reason' => $notes
            ]);
            $profile->user->update(['approval_status' => 'DRAFT']);

            \App\Models\AuditLog::record('updated', 'Customers', "Profil ditolak (Draft): {$profile->user->name}", [], ['status' => 'DRAFT'], $profile->user_id);
            return $profile->fresh();
        }

        $oldData = (array) $profile->last_approved_data;
        unset($oldData['id'], $oldData['user_id'], $oldData['last_approved_data']);

        $oldData['status']           = 'APPROVED';
        $oldData['rejection_reason'] = $notes; // Keep the reason even in rollback

        $profile->update($oldData);

        // Rollback Areas on User
        if (isset($oldData['area_ids'])) {
            $profile->user->areas()->sync($oldData['area_ids']);
            if (!empty($oldData['area_ids'])) {
                $profile->user->update(['area_id' => $oldData['area_ids'][0]]);
            }
        }

        $profile->user->update(['approval_status' => 'ACTIVE']);

        \App\Models\AuditLog::record('updated', 'Customers', "Profil ditolak (Rollback ke Aktif): {$profile->user->name}", [], ['status' => 'ACTIVE'], $profile->user_id);
        return $profile->fresh();
    }

    /**
     * PATCH /customers/{user}/target
     * Quick update for sales targets (bypasses full approval chain)
     */
    public function updateTarget(Request $request, User $user)
    {
        $data = $request->validate([
            'target_perbulan_1' => 'sometimes|integer|min:0',
            'target_perbulan_2' => 'sometimes|integer|min:0',
            'target_perbulan_3' => 'sometimes|integer|min:0',
        ]);

        $profile = $user->customerProfile()->firstOrCreate(['user_id' => $user->id]);
        $profile->update($data);

        return response()->json([
            'message' => 'Target berhasil diperbarui.',
            'profile' => $profile
        ]);
    }

    /**
     * GET /customers/{user}/yearly-targets
     */
    public function getYearlyTargets(Request $request, User $user)
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('customer_monthly_targets', 'brand')) {
            try {
                \Illuminate\Support\Facades\Schema::table('customer_monthly_targets', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('brand')->default('Enerbion');
                    $table->dropUnique(['customer_id', 'year']);
                    $table->unique(['customer_id', 'year', 'brand']);
                });
            } catch (\Exception $e) {
                // Ignore errors if constraint already changed
            }
        }

        $year = $request->input('year', date('Y'));
        $brand = $request->input('brand', \App\Models\Brand::orderBy('name')->value('name') ?? 'Enerbion');

        $target = \App\Models\CustomerMonthlyTarget::firstOrCreate(
            ['customer_id' => $user->id, 'year' => $year, 'brand' => $brand],
            ['m1' => 0, 'm2' => 0, 'm3' => 0, 'm4' => 0, 'm5' => 0, 'm6' => 0, 'm7' => 0, 'm8' => 0, 'm9' => 0, 'm10' => 0, 'm11' => 0, 'm12' => 0]
        );

        $actualsQuery = \App\Models\StockOut::where('buyer_id', $user->id)
            ->whereYear('sold_date', $year);

        if ($request->has('brand')) {
            $actualsQuery->whereHas('product', function ($q) use ($request) {
                $q->where('brand', $request->brand);
            });
        }

        $actualsData = $actualsQuery
            ->selectRaw('EXTRACT(MONTH FROM sold_date) as month, SUM(qty) as total')
            ->groupBy('month')
            ->get()
            ->pluck('total', 'month')
            ->toArray();

        $actuals = [];
        for ($i = 1; $i <= 12; $i++) {
            $actuals["a{$i}"] = (int)($actualsData[$i] ?? 0);
        }

        $response = $target->toArray();
        $response['actuals'] = $actuals;

        return response()->json($response);
    }

    /**
     * PUT /customers/{user}/yearly-targets
     */
    public function updateYearlyTargets(Request $request, User $user)
    {
        if ($request->user()?->isDRM()) {
            return response()->json(['message' => 'DRM hanya dapat melihat target.'], 403);
        }

        $data = $request->validate([
            'year' => 'required|integer',
            'brand' => 'required|string',
            'm1' => 'required|integer|min:0',
            'm2' => 'required|integer|min:0',
            'm3' => 'required|integer|min:0',
            'm4' => 'required|integer|min:0',
            'm5' => 'required|integer|min:0',
            'm6' => 'required|integer|min:0',
            'm7' => 'required|integer|min:0',
            'm8' => 'required|integer|min:0',
            'm9' => 'required|integer|min:0',
            'm10' => 'required|integer|min:0',
            'm11' => 'required|integer|min:0',
            'm12' => 'required|integer|min:0',
        ]);

        $target = \App\Models\CustomerMonthlyTarget::updateOrCreate(
            ['customer_id' => $user->id, 'year' => $data['year'], 'brand' => $data['brand']],
            $data
        );

        return response()->json([
            'message' => 'Target tahunan berhasil diperbarui.',
            'target' => $target
        ]);
    }
}
