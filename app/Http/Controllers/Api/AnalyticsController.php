<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function kpi(Request $request)
    {
        $user = $request->user();
        $isCustomer = strtolower($user->role) === 'customer';
        $isDRM = strtolower($user->role) === 'drm';
        $myCustomerIds = $isDRM ? \App\Models\CustomerProfile::where('drm_id', $user->id)->pluck('user_id') : null;

        $totalSoldQuery = InventoryItem::where('status', 'SOLD');
        $totalClaimsQuery = Claim::query();
        $activeWarrantiesQuery = InventoryItem::where('status', 'SOLD')
            ->whereDate('warranty_end_date', '>', now());
        $totalScrapQuery = \App\Models\ScrapSettlement::where('status', 'APPROVED');

        if ($isDRM) {
            $totalSoldQuery->whereIn('buyer_id', $myCustomerIds);
            $totalClaimsQuery->whereHas('inventoryItem', fn($q) => $q->whereIn('buyer_id', $myCustomerIds));
            $activeWarrantiesQuery->whereIn('buyer_id', $myCustomerIds);
            $totalScrapQuery->whereIn('user_id', $myCustomerIds);
        } elseif ($isCustomer) {
            $totalSoldQuery->where('buyer_id', $user->id);
            $totalClaimsQuery->where('claimant_id', $user->id);
            $activeWarrantiesQuery->where('buyer_id', $user->id);
            $totalScrapQuery->where('user_id', $user->id);
        }

        $totalSold = $totalSoldQuery->count();
        $totalClaims = $totalClaimsQuery->count();
        $approvedClaims = (clone $totalClaimsQuery)->whereIn('status', ['APPROVED', 'REPLACED', 'COMPLETED'])->count();
        $declinedClaims = (clone $totalClaimsQuery)->where('status', 'DECLINED')->count();
        $activeWarranties = $activeWarrantiesQuery->count();
        $totalScrap = $totalScrapQuery->count();

        $pendingScrapQuery = InventoryItem::where('status', 'PENDING_SCRAP');
        if ($isDRM) {
            $pendingScrapQuery->whereIn('buyer_id', $myCustomerIds);
        } elseif ($isCustomer) {
            $pendingScrapQuery->where('buyer_id', $user->id);
        }
        $pendingScrap = $pendingScrapQuery->count();

        return response()->json([
            'total_sold' => $totalSold,
            'total_claims' => $totalClaims,
            'total_scrap' => $totalScrap,
            'pending_scrap' => $pendingScrap,
            'claim_ratio' => $totalSold > 0 ? round(($totalClaims / $totalSold) * 100, 1) : 0,
            'approved_claims' => $approvedClaims,
            'declined_claims' => $declinedClaims,
            'approval_rate' => $totalClaims > 0 ? round(($approvedClaims / $totalClaims) * 100, 1) : 0,
            'active_warranties' => $activeWarranties,
            'warranty_ratio' => $totalSold > 0 ? round(($activeWarranties / $totalSold) * 100, 1) : 0,
            'drm_performance' => $isCustomer ? [] : $this->getDrmPerformance(),
            'customer_performance' => $isCustomer ? [] : $this->getCustomerPerformance($user),
            'product_performance' => $isCustomer ? [] : $this->getSalesPerformance(),
            'stock_performance' => $this->getStockPerformance($user),
        ]);
    }

    private function getCustomerPerformance(User $user): array
    {
        $query = User::where('role', 'customer');
        if (strtolower($user->role) === 'drm') {
            $query->whereHas('customerProfile', fn($q) => $q->where('drm_id', $user->id));
        }

        $currentYear = date('Y');
        $currentMonth = date('n');
        
        $customers = $query->get();
        return $customers->map(function ($u) use ($currentYear, $currentMonth) {
            $actual = StockOut::where('buyer_id', $u->id)
                ->whereYear('sold_date', $currentYear)
                ->whereMonth('sold_date', $currentMonth)
                ->sum('qty');
            
            $target = \App\Models\CustomerMonthlyTarget::where('customer_id', $u->id)
                ->where('year', $currentYear)
                ->sum("m{$currentMonth}");
            
            return [
                'name' => $u->name,
                'actual' => (int)$actual,
                'target' => (int)$target,
                'percentage' => $target > 0 ? round(($actual / $target) * 100, 1) : 0,
            ];
        })->sortByDesc('actual')->take(10)->values()->toArray();
    }

    private function getDrmPerformance(): array
    {
        $drms = User::where('role', 'DRM')->get();
        $currentYear = date('Y');
        $currentMonth = date('n');
        
        return $drms->map(function ($u) use ($currentYear, $currentMonth) {
            $actual = StockOut::join('customer_profiles', 'stock_outs.buyer_id', '=', 'customer_profiles.user_id')
                ->where('customer_profiles.drm_id', $u->id)
                ->whereYear('stock_outs.sold_date', $currentYear)
                ->whereMonth('stock_outs.sold_date', $currentMonth)
                ->sum('stock_outs.qty');
            
            $customerIds = \App\Models\CustomerProfile::where('drm_id', $u->id)->pluck('user_id');
            
            $target = \App\Models\CustomerMonthlyTarget::whereIn('customer_id', $customerIds)
                ->where('year', $currentYear)
                ->get()
                ->sum(fn($t) => $t->{"m{$currentMonth}"});

            return [
                'name' => $u->name,
                'actual' => (int)$actual,
                'target' => (int)$target,
                'percentage' => $target > 0 ? round(($actual / $target) * 100, 1) : 0,
            ];
        })->sortByDesc('actual')->values()->toArray();
    }

    public function salesReport(Request $request)
    {
        $salesUsers = User::whereIn('role', ['DRM', 'customer'])->with('area')->get();

        $performance = $salesUsers->map(function ($user) {
            $soldCount = InventoryItem::where('buyer_id', $user->id)->where('status', 'SOLD')->count();
            $claimsCount = Claim::where('claimant_id', $user->id)->count();
            $ordersCount = SalesOrder::where('requester_id', $user->id)->count();

            return [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'area' => $user->area?->name ?? '—',
                'total_purchased' => $soldCount,
                'total_claims' => $claimsCount,
                'total_orders' => $ordersCount,
            ];
        })->sortByDesc('total_purchased')->values();

        return response()->json(['sales_report' => $performance]);
    }

    public function stockReport(Request $request)
    {
        $products = Product::all()->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'sn_code' => $product->sn_code,
                'total_stock' => $product->totalStock(),
                'available' => $product->availableStock(),
                'sold' => $product->soldStock(),
                'stock_in' => $product->stockIn(),
                'stock_out' => $product->stockOut(),
                'min_stock' => $product->min_stock,
                'is_low_stock' => $product->isLowStock(),
                'target_monthly' => $product->target_monthly,
                'achievement' => $product->target_monthly > 0
                    ? round(($product->soldStock() / $product->target_monthly) * 100, 1)
                    : 0,
            ];
        });

        return response()->json(['stock_report' => $products]);
    }

    private function getSalesPerformance(): array
    {
        $products = Product::all();
        return $products->map(function ($product) {
            $soldCount = $product->soldStock();
            return [
                'name' => $product->name,
                'target' => $product->target_monthly,
                'actual' => $soldCount,
                'percentage' => $product->target_monthly > 0
                    ? round(($soldCount / $product->target_monthly) * 100, 1) : 0,
            ];
        })->toArray();
    }

    private function getStockPerformance(User $user): array
    {
        $products = Product::all();
        $isDrm = strtolower($user->role) === 'drm';
        $isCustomer = strtolower($user->role) === 'customer';
        $myCustomerIds = $isDrm ? \App\Models\CustomerProfile::where('drm_id', $user->id)->pluck('user_id') : null;

        $results = $products->map(function ($product) use ($isDrm, $isCustomer, $myCustomerIds, $user) {
            $query = $product->inventoryItems()->where('status', 'SOLD');
            if ($isDrm) {
                $query->whereIn('buyer_id', $myCustomerIds);
            } elseif ($isCustomer) {
                $query->where('buyer_id', $user->id);
            }

            $count = $query->count();

            return [
                'name'      => $product->name,
                'available' => ($isDrm || $isCustomer) ? $count : $product->availableStock(), // For customers/DRM, available means 'bought count'
                'min_stock' => $product->min_stock,
                'healthy'   => ($isDrm || $isCustomer) ? true : !$product->isLowStock(),
            ];
        });

        // For DRM and Customer, filter only products that have been bought and sort by count
        if ($isDrm || $isCustomer) {
            return $results->filter(fn($r) => $r['available'] > 0)
                ->sortByDesc('available')
                ->values()
                ->toArray();
        }

        return $results->toArray();
    }

    /**
     * GET /analytics/dealer-performance
     * Monthly achievement per dealer (distribusi user)
     */
    public function dealerPerformance(Request $request)
    {
        $month = (int)$request->input('month', now()->month);
        $year  = (int)$request->input('year', now()->year);

        $dealers = User::where('role', 'customer')->get();

        $data = $dealers->map(function (User $dealer) use ($month, $year) {
            $monthlyOrders = SalesOrder::where('requester_id', $dealer->id)
                ->whereMonth('created_at', $month)
                ->whereYear('created_at', $year)
                ->where('status', '!=', 'CANCELLED')
                ->sum('qty');

            $target = \App\Models\CustomerMonthlyTarget::where('customer_id', $dealer->id)
                ->where('year', $year)
                ->sum("m{$month}");

            return [
                'dealer_id'       => $dealer->id,
                'dealer_name'     => $dealer->name,
                'customer_code'   => $dealer->customer_code,
                'target_perbulan' => (int)$target,
                'realisasi'       => (int)$monthlyOrders,
                'achievement_pct' => $target > 0 ? round(($monthlyOrders / $target) * 100, 1) : null,
            ];
        });

        return response()->json([
            'period' => Carbon::create($year, $month)->translatedFormat('F Y'),
            'data'   => $data,
        ]);
    }

    /**
     * GET /analytics/warranty-ratio
     * Claim ratio and warranty rate per dealer
     */
    public function warrantyRatio(Request $request)
    {
        $dealers = User::where('role', 'customer')->get();

        $data = $dealers->map(function (User $dealer) {
            $totalSO = SalesOrder::where('requester_id', $dealer->id)
                ->where('status', '!=', 'CANCELLED')
                ->sum('qty');

            $totalClaims = Claim::where('claimant_id', $dealer->id)->count();

            $activeWarranty = InventoryItem::where('buyer_id', $dealer->id)
                ->where('status', 'SOLD')
                ->whereDate('warranty_end_date', '>', now())
                ->count();

            return [
                'dealer_id'       => $dealer->id,
                'dealer_name'     => $dealer->name,
                'customer_code'   => $dealer->customer_code,
                'total_so_qty'    => $totalSO,
                'total_claims'    => $totalClaims,
                'claim_ratio_pct' => $totalSO > 0 ? round(($totalClaims / $totalSO) * 100, 2) : 0,
                'active_warranty' => $activeWarranty,
                'warranty_rate_pct' => $totalSO > 0 ? round(($activeWarranty / $totalSO) * 100, 2) : 0,
            ];
        });

        // Overall global stats
        $globalSold   = InventoryItem::where('status', 'SOLD')->count();
        $globalClaims = Claim::count();
        $globalActiveWarranty = InventoryItem::where('status', 'SOLD')
            ->whereDate('warranty_end_date', '>', now())
            ->count();

        return response()->json([
            'summary' => [
                'total_sold'          => $globalSold,
                'total_claims'        => $globalClaims,
                'global_claim_ratio'  => $globalSold > 0 ? round(($globalClaims / $globalSold) * 100, 2) : 0,
                'active_warranty'     => $globalActiveWarranty,
                'global_warranty_rate'=> $globalSold > 0 ? round(($globalActiveWarranty / $globalSold) * 100, 2) : 0,
            ],
            'per_dealer' => $data,
        ]);
    }
}
