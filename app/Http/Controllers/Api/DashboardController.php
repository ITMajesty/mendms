<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $user = $request->user();

        return match ($user->role) {
            'operasional' => $this->adminStats(),
            'warehouse'   => $this->warehouseStats($request),
            'DRM'         => $this->drmStats($user),
            'DDM'         => $this->ddmStats($user),
            'customer'    => $this->customerStats($user),
            'admin_accounting' => $this->accountingStats(),
            'direktur', 'superadmin', 'developer' => $this->direkturStats(),
            default => response()->json([]),
        };
    }

    public function customersChart(Request $request)
    {
        $period = $request->input('period', '7d');
        $days = match ($period) {
            '1d' => 1,
            '7d' => 7,
            '1m' => 30,
            default => 7,
        };

        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->startOfDay();
            $dateStr = $date->format('Y-m-d');

            $newCustomers = User::where('role', 'customer')
                ->whereDate('created_at', $dateStr)->get();

            $data[] = [
                'date' => $dateStr,
                'label' => $date->format('d M'),
                'count' => $newCustomers->count(),
                'details' => [
                    'names' => $newCustomers->pluck('name')->values(),
                ]
            ];
        }

        return response()->json(['chart' => $data, 'period' => $period]);
    }

    private function adminStats()
    {
        return response()->json([
            'total_users' => User::count(),
            'active_warranties' => InventoryItem::where('status', 'SOLD')
                ->whereDate('warranty_end_date', '>', now())->count(),
            'pending_claims' => Claim::where('status', 'PENDING')->count(),
            'approved_claims' => Claim::whereIn('status', ['APPROVED', 'REPLACED', 'COMPLETED'])->count(),
            'declined_claims' => Claim::where('status', 'DECLINED')->count(),
        ]);
    }

    public function warehouseStats(?Request $request = null)
    {
        return response()->json([
            'total_stock' => InventoryItem::where('status', 'AVAILABLE')->count(),
            'low_stock_products' => Product::all()->filter(fn($p) => $p->isLowStock())->values()->map(fn($p) => [
                'id' => $p->id, 'name' => $p->name, 'available' => $p->availableStock(), 'min_stock' => $p->min_stock,
            ]),
            'total_products' => Product::count(),
            'pending_pick_so' => SalesOrder::whereIn('status', ['APPROVED', 'PICKING'])->count(),
            'pending_replacement' => Claim::whereIn('status', ['APPROVED'])->count(),
            'pending_scrap_claim' => Claim::whereIn('status', ['PENDING_SCRAP_SETTLEMENT'])->count(),
            'recent_claims' => Claim::with(['inventoryItem.product', 'claimant'])->latest()->take(5)->get(),
        ]);
    }

    private function drmStats(User $user)
    {
        $myCustomerIds = \App\Models\CustomerProfile::where('drm_id', $user->id)->pluck('user_id');

        return response()->json([
            'total_sales_qty' => InventoryItem::where('status', 'SOLD')
                ->whereIn('buyer_id', $myCustomerIds)->count(),
            'total_customers' => $myCustomerIds->count(),
            'pending_claims' => Claim::where('status', 'PENDING')
                ->where(function($q) use ($user, $myCustomerIds) {
                    $q->where('claimant_id', $user->id)
                      ->orWhereHas('inventoryItem', fn($iq) => $iq->whereIn('buyer_id', $myCustomerIds));
                })->count(),
            'approved_claims' => Claim::whereIn('status', ['APPROVED', 'REPLACED', 'COMPLETED'])
                ->where(function($q) use ($user, $myCustomerIds) {
                    $q->where('claimant_id', $user->id)
                      ->orWhereHas('inventoryItem', fn($iq) => $iq->whereIn('buyer_id', $myCustomerIds));
                })->count(),
            'pending_orders' => SalesOrder::whereIn('requester_id', $myCustomerIds->push($user->id))->where('status', 'PENDING')->count(),
            'pending_scrap' => InventoryItem::where('status', 'PENDING_SCRAP')
                ->whereIn('buyer_id', $myCustomerIds)->count(),
            'scrap_done' => \App\Models\ScrapSettlement::whereIn('user_id', $myCustomerIds)
                ->where('status', 'APPROVED')->count(),
        ]);
    }

    private function ddmStats(User $user)
    {
        return response()->json([
            'total_customers' => User::where('role', 'customer')->count(),
            'total_drms'      => User::where('role', 'DRM')->count(),
            'pending_claims'  => Claim::where('status', 'PENDING')->count(),
            'approved_claims' => Claim::whereIn('status', ['APPROVED', 'REPLACED', 'COMPLETED'])->count(),
        ]);
    }

    private function customerStats(User $user)
    {
        return response()->json([
            'total_baterai' => InventoryItem::where('buyer_id', $user->id)->count(),
            'active_warranties' => InventoryItem::where('buyer_id', $user->id)
                ->where('status', 'SOLD')
                ->whereDate('warranty_end_date', '>', now())->count(),
            'total_claims' => Claim::where('claimant_id', $user->id)->count(),
            'pending_claims' => Claim::where('claimant_id', $user->id)->where('status', 'PENDING')->count(),
            'approved_claims' => Claim::where('claimant_id', $user->id)
                ->whereIn('status', ['APPROVED', 'REPLACED', 'COMPLETED'])->count(),
            'declined_claims' => Claim::where('claimant_id', $user->id)->where('status', 'DECLINED')->count(),
            'pending_orders' => SalesOrder::where('requester_id', $user->id)->where('status', 'PENDING')->count(),
            'pending_scrap' => InventoryItem::where('buyer_id', $user->id)->where('status', 'PENDING_SCRAP')->count(),
            'scrap_done' => \App\Models\ScrapSettlement::where('user_id', $user->id)->where('status', 'APPROVED')->count(),
        ]);
    }

    private function accountingStats()
    {
        return response()->json([
            'total_stock' => InventoryItem::where('status', 'AVAILABLE')->count(),
            'low_stock_count' => Product::all()->filter(fn($p) => $p->isLowStock())->count(),
            'total_sales' => InventoryItem::where('status', 'SOLD')->count(),
            'active_warranties' => InventoryItem::where('status', 'SOLD')
                ->whereDate('warranty_end_date', '>', now())->count(),
            'pending_claims' => Claim::where('status', 'PENDING')->count(),
            'approved_claims' => Claim::whereIn('status', ['APPROVED', 'REPLACED', 'COMPLETED'])->count(),
            'declined_claims' => Claim::where('status', 'DECLINED')->count(),
            'total_customers' => User::where('role', 'customer')->count(),
            'total_users' => User::count(),
        ]);
    }

    private function direkturStats()
    {
        return response()->json([
            'total_stock' => InventoryItem::where('status', 'AVAILABLE')->count(),
            'low_stock_count' => Product::all()->filter(fn($p) => $p->isLowStock())->count(),
            'total_sales' => InventoryItem::where('status', 'SOLD')->count(),
            'active_warranties' => InventoryItem::where('status', 'SOLD')
                ->whereDate('warranty_end_date', '>', now())->count(),
            'pending_claims' => Claim::where('status', 'PENDING')->count(),
            'approved_claims' => Claim::whereIn('status', ['APPROVED', 'REPLACED', 'COMPLETED'])->count(),
            'declined_claims' => Claim::where('status', 'DECLINED')->count(),
            'goodwill_queue' => Claim::where('status', 'NEED_DIRECTOR_APPROVAL')->count(),
            'total_customers' => User::where('role', 'customer')->count(),
            'total_users' => User::count(),
        ]);
    }

    // ─── Charts ──────────────────────────────────────────────────────

    public function claimsChart(Request $request)
    {
        $user = $request->user();
        $period = $request->input('period', '7d');
        $days = match ($period) {
            '1d' => 1,
            '7d' => 7,
            '1m' => 30,
            default => 7,
        };

        $myCustomerIds = null;
        if ($user->role === 'DRM') {
            $myCustomerIds = \App\Models\CustomerProfile::where('drm_id', $user->id)->pluck('user_id');
        }

        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->startOfDay();
            $dateStr = $date->format('Y-m-d');

            $submittedQuery = Claim::with('claimant')->whereDate('created_at', $dateStr);
            $approvedQuery = Claim::with('claimant')->whereIn('status', ['APPROVED', 'REPLACED', 'COMPLETED'])->whereDate('reviewed_at', $dateStr);
            $declinedQuery = Claim::with('claimant')->where('status', 'DECLINED')->whereDate('reviewed_at', $dateStr);

            if ($user->role === 'customer') {
                $submittedQuery->where('claimant_id', $user->id);
                $approvedQuery->where('claimant_id', $user->id);
                $declinedQuery->where('claimant_id', $user->id);
            } elseif ($user->role === 'DRM') {
                $drmClaimCondition = function($q) use ($user, $myCustomerIds) {
                    $q->where('claimant_id', $user->id)
                      ->orWhereHas('inventoryItem', fn($iq) => $iq->whereIn('buyer_id', $myCustomerIds));
                };
                $submittedQuery->where($drmClaimCondition);
                $approvedQuery->where($drmClaimCondition);
                $declinedQuery->where($drmClaimCondition);
            }

            $submittedClaims = $submittedQuery->get();
            $approvedClaims = $approvedQuery->get();
            $declinedClaims = $declinedQuery->get();

            $data[] = [
                'date' => $dateStr,
                'label' => $date->format('d M'),
                'submitted' => $submittedClaims->count(),
                'approved' => $approvedClaims->count(),
                'declined' => $declinedClaims->count(),
                'details' => [
                    'submitted' => $submittedClaims->map(fn($c) => $c->claimant->name ?? 'Unknown')->unique()->values(),
                    'approved' => $approvedClaims->map(fn($c) => $c->claimant->name ?? 'Unknown')->unique()->values(),
                    'declined' => $declinedClaims->map(fn($c) => ($c->claimant->name ?? 'Unknown') . ($c->rejection_reason ? " (Alasan: {$c->rejection_reason})" : ""))->unique()->values(),
                ]
            ];
        }

        return response()->json(['chart' => $data, 'period' => $period]);
    }

    public function stockChart(Request $request)
    {
        $period = $request->input('period', '7d');
        $days = match ($period) {
            '1d' => 1,
            '7d' => 7,
            '1m' => 30,
            default => 7,
        };

        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->startOfDay();
            $dateStr = $date->format('Y-m-d');

            $data[] = [
                'date' => $dateStr,
                'label' => $date->format('d M'),
                'stock_in' => StockIn::whereDate('received_date', $dateStr)->sum('qty'),
                'stock_out' => StockOut::whereDate('sold_date', $dateStr)->sum('qty'),
            ];
        }

        return response()->json(['chart' => $data, 'period' => $period]);
    }
}
