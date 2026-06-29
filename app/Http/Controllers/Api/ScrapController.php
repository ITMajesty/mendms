<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\ScrapSettlement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ScrapController extends Controller
{
    /**
     * Mark an item as PENDING_SCRAP (distribusi / sales_area only).
     */
    public function markPending(Request $request)
    {
        $request->validate([
            'inventory_item_ids' => 'required|array',
            'inventory_item_ids.*' => 'exists:inventory_items,id'
        ]);

        $user = $request->user();

        // Only mark items that belong to the user and are AVAILABLE
        $count = InventoryItem::whereIn('id', $request->inventory_item_ids)
            ->where('buyer_id', $user->id)
            ->where('status', 'AVAILABLE')
            ->update(['status' => 'PENDING_SCRAP']);

        return response()->json([
            'message' => "$count baterai berhasil ditandai sebagai Pending Scrap.",
            'updated' => $count
        ]);
    }

    /**
     * Get pending scrap items for the logged in user.
     */
    public function pendingItems(Request $request)
    {
        $user = $request->user();
        
        $items = InventoryItem::with('product')
            ->where('buyer_id', $user->id)
            ->where('status', 'PENDING_SCRAP')
            ->get();

        return response()->json(['data' => $items]);
    }

    /**
     * Submit bulk settlement for pending scrap items.
     */
    public function settleBulk(Request $request)
    {
        $request->validate([
            'inventory_item_ids' => 'required|string', // Comma separated IDs
            'photo_batteries' => 'required|image|max:2048',
            'photo_transfer' => 'required|image|max:2048',
            'notes' => 'nullable|string'
        ]);

        $user = $request->user();
        
        // Convert comma separated string to array
        $itemIds = array_map('trim', explode(',', $request->inventory_item_ids));
        if (count($itemIds) === 0 || empty($itemIds[0])) {
            return response()->json(['message' => 'Tidak ada baterai yang dipilih.'], 422);
        }

        // Verify items and check permissions
        $query = InventoryItem::whereIn('id', $itemIds);
        
        if ($user->role === 'customer') {
            $query->where('buyer_id', $user->id);
        } elseif ($user->role === 'DRM') {
            $query->whereHas('buyer.customerProfile', function($q) use ($user) {
                $q->where('drm_id', $user->id);
            });
        } elseif ($user->role === 'DDM') {
            // DDM sees all
        }
        // Superadmin/Direktur see everything
        
        $validItems = $query->whereIn('status', ['AVAILABLE', 'PENDING_SCRAP', 'SOLD'])->get();

        if ($validItems->count() !== count($itemIds)) {
            return response()->json(['message' => 'Beberapa baterai tidak valid, sudah diproses, atau bukan milik Anda.'], 422);
        }

        try {
            DB::beginTransaction();

            $photoBatPath = $request->file('photo_batteries')->store('scrap_photos', 'public');
            $photoTfPath = $request->file('photo_transfer')->store('scrap_photos', 'public');

            $settlement = ScrapSettlement::create([
                'user_id' => $user->id,
                'photo_batteries' => $photoBatPath,
                'photo_transfer' => $photoTfPath,
                'notes' => $request->notes,
                'status' => 'APPROVED', // Instant completed as requested
                'approved_at' => now()
            ]);

            // Assign items to settlement and update status to SCRAP
            InventoryItem::whereIn('id', $validItems->pluck('id'))->update([
                'scrap_settlement_id' => $settlement->id,
                'status' => 'SCRAP'
            ]);

            // Automatically finalize associated claims
            \App\Models\Claim::whereIn('inventory_item_id', $validItems->pluck('id'))
                ->where('status', 'PENDING_SCRAP_SETTLEMENT')
                ->update([
                    'status' => 'COMPLETED',
                    'completed_at' => now()
                ]);

            DB::commit();

            // Record Audit Log
            \App\Models\AuditLog::record(
                'created', 'Scrap Management',
                "Submit scrap settlement (Instant Complete): " . count($itemIds) . " unit baterai",
                [], $settlement->toArray(), $settlement->id
            );

            return response()->json([
                'message' => 'Scrap settlement berhasil diselesaikan.',
                'settlement_id' => $settlement->id
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal submit scrap: ' . $e->getMessage()], 500);
        }
    }

    /**
     * History of scrap settlements for the logged in user.
     */
    public function history(Request $request)
    {
        $user = $request->user();
        
        $query = ScrapSettlement::with(['inventoryItems.product', 'inventoryItems.replacedBy.product', 'inventoryItems.buyer.customerProfile.drm', 'approvedBy', 'user'])
            ->latest();

        if (strtolower($user->role) === 'drm') {
            $myCustomerIds = \App\Models\CustomerProfile::where('drm_id', $user->id)->pluck('user_id');
            $query->where(function($q) use ($user, $myCustomerIds) {
                $q->where('user_id', $user->id)
                  ->orWhereHas('inventoryItems', function($iq) use ($myCustomerIds) {
                      $iq->whereIn('buyer_id', $myCustomerIds);
                  });
            });
        } elseif (strtolower($user->role) === 'customer') {
            $query->where(function($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhereHas('inventoryItems', function($iq) use ($user) {
                      $iq->where('buyer_id', $user->id);
                  });
            });
        } elseif ($user->role !== 'superadmin' && $user->role !== 'direktur' && $user->role !== 'DDM' && $user->role !== 'admin_accounting' && strtolower($user->role) !== 'warehouse') {
            $query->where('user_id', $user->id);
        }

        $settlements = $query->get()->map(function ($s) {
            return [
                'id'             => $s->id,
                'status'         => $s->status,
                'notes'          => $s->notes,
                'reject_reason'  => $s->reject_reason,
                'photo_batteries'=> $s->photo_batteries,
                'photo_transfer' => $s->photo_transfer,
                'created_at'     => $s->created_at,
                'approved_at'    => $s->approved_at,
                'submitter'      => $s->user ? ['id' => $s->user->id, 'name' => $s->user->name] : null,
                'approved_by'    => $s->approvedBy ? ['id' => $s->approvedBy->id, 'name' => $s->approvedBy->name] : null,
                'inventory_items' => $s->inventoryItems->map(fn($item) => [
                    'id'             => $item->id,
                    'invoice_number' => $item->invoice_number,
                    'status'         => $item->status,
                    'product'        => $item->product ? ['name' => $item->product->name, 'sn_code' => $item->product->sn_code] : null,
                    'replaced_by'    => $item->replacedBy ? [
                        'invoice_number' => $item->replacedBy->invoice_number,
                        'product_name'   => $item->replacedBy->product?->name
                    ] : null,
                    'buyer' => $item->buyer ? [
                        'id' => $item->buyer->id,
                        'name' => $item->buyer->name,
                        'drm' => $item->buyer->customerProfile?->drm?->name ?? '—',
                    ] : null,
                ]),
            ];
        });

        return response()->json(['data' => $settlements]);
    }

    /**
     * Approve or reject a scrap settlement (Director only).
     */
    public function reviewSettlement(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'reason' => 'nullable|string|max:500',
        ]);

        $settlement = ScrapSettlement::findOrFail($id);
        
        if ($settlement->status !== 'PENDING_DIRECTOR_APPROVAL') {
            return response()->json(['message' => 'Settlement ini sudah di-review.'], 422);
        }

        $settlement->status = $request->action === 'approve' ? 'APPROVED' : 'REJECTED';
        $settlement->approved_by = $request->user()->id;
        $settlement->approved_at = now();
        if ($request->filled('reason')) {
            $settlement->reject_reason = $request->reason;
        }
        $settlement->save();

        if ($request->action === 'reject') {
            // Revert inventory items to PENDING_SCRAP
            InventoryItem::where('scrap_settlement_id', $settlement->id)->update([
                'status' => 'PENDING_SCRAP',
                'scrap_settlement_id' => null
            ]);
        } else {
            // If approved, finalize the associated claims (if any)
            $itemIds = InventoryItem::where('scrap_settlement_id', $settlement->id)->pluck('id');
            \App\Models\Claim::whereIn('inventory_item_id', $itemIds)
                ->where('status', 'PENDING_SCRAP_SETTLEMENT')
                ->update([
                    'status' => 'COMPLETED',
                    'completed_at' => now()
                ]);
        }

        // Record Audit Log
        \App\Models\AuditLog::record(
            'updated', 'Scrap Management',
            "Direktur " . ($request->action === 'approve' ? 'menyetujui' : 'MENOLAK') . " settlement scrap #{$settlement->id}",
            ['status' => 'PENDING_DIRECTOR_APPROVAL'], ['status' => $settlement->status, 'reason' => $request->reason], $settlement->id
        );

        return response()->json(['message' => 'Settlement berhasil di-' . $request->action]);
    }
}
