<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\StockOut;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MarketAnalyticsController extends Controller
{
    /**
     * Get target & market analytics: Pie charts, leaderboard, geolocation.
     */
    public function getAnalytics(Request $request)
    {
        try {
            $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
            $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

            $brandSql = "COALESCE(products.brand, CASE WHEN products.name ILIKE '%ENERBION%' THEN 'Enerbion' WHEN products.name ILIKE '%XINERGY%' THEN 'Xinergy' ELSE 'Lainnya' END) as brand";
            
            // 1. Sales by Brand
            $brandComposition = StockOut::join('products', 'stock_outs.product_id', '=', 'products.id')
                ->whereBetween('stock_outs.sold_date', [$startDate, $endDate])
                ->select(DB::raw($brandSql), DB::raw('SUM(stock_outs.qty) as total_qty'))
                ->groupBy(DB::raw("COALESCE(products.brand, CASE WHEN products.name ILIKE '%ENERBION%' THEN 'Enerbion' WHEN products.name ILIKE '%XINERGY%' THEN 'Xinergy' ELSE 'Lainnya' END)"))
                ->get();

            // 2. SKU
            $skuComposition = StockOut::join('products', 'stock_outs.product_id', '=', 'products.id')
                ->whereBetween('stock_outs.sold_date', [$startDate, $endDate])
                ->select(DB::raw($brandSql), 'products.name as sku', DB::raw('SUM(stock_outs.qty) as total_qty'))
                ->groupBy(DB::raw("COALESCE(products.brand, CASE WHEN products.name ILIKE '%ENERBION%' THEN 'Enerbion' WHEN products.name ILIKE '%XINERGY%' THEN 'Xinergy' ELSE 'Lainnya' END)"), 'products.name')
                ->orderByDesc('total_qty')
                ->limit(10)
                ->get();

            // 3. Customer Leaderboard
            $customerLeaderboard = StockOut::join('users', 'stock_outs.buyer_id', '=', 'users.id')
                ->whereBetween('stock_outs.sold_date', [$startDate, $endDate])
                ->select('users.name as customer_name', DB::raw('SUM(stock_outs.qty) as total_qty'))
                ->groupBy('users.id', 'users.name')
                ->orderByDesc('total_qty')
                ->limit(10)
                ->get();

            // 4. Geo
            $geoComposition = StockOut::join('users', 'stock_outs.buyer_id', '=', 'users.id')
                ->leftJoin('areas', 'users.area_id', '=', 'areas.id')
                ->whereBetween('stock_outs.sold_date', [$startDate, $endDate])
                ->select('areas.name as city_name', DB::raw('SUM(stock_outs.qty) as total_qty'))
                ->groupBy('areas.id', 'areas.name')
                ->orderByDesc('total_qty')
                ->get();

            $startMonth = Carbon::parse($startDate)->month;
            $startYear = Carbon::parse($startDate)->year;
            $endMonth = Carbon::parse($endDate)->month;
            $endYear = Carbon::parse($endDate)->year;

            $yearlyTargets = \App\Models\CustomerMonthlyTarget::whereBetween('year', [$startYear, $endYear])->get()->groupBy('customer_id');

            $calculateTarget = function($customerId) use ($yearlyTargets, $startYear, $startMonth, $endYear, $endMonth) {
                $totalTarget = 0;
                $targets = $yearlyTargets->get($customerId, collect());
                
                foreach($targets as $t) {
                    for ($m = 1; $m <= 12; $m++) {
                        $isIncluded = false;
                        if ($startYear == $endYear) {
                            if ($t->year == $startYear && $m >= $startMonth && $m <= $endMonth) $isIncluded = true;
                        } else {
                            if ($t->year == $startYear && $m >= $startMonth) $isIncluded = true;
                            if ($t->year == $endYear && $m <= $endMonth) $isIncluded = true;
                            if ($t->year > $startYear && $t->year < $endYear) $isIncluded = true;
                        }
                        if ($isIncluded) {
                            $totalTarget += $t->{"m{$m}"};
                        }
                    }
                }
                return $totalTarget;
            };

            // 5. DRM Leaderboard
            $drmLeaderboard = User::where('role', 'DRM')
                ->get()
                ->map(function($u) use ($startDate, $endDate, $calculateTarget) {
                    $totalQty = StockOut::join('customer_profiles', 'stock_outs.buyer_id', '=', 'customer_profiles.user_id')
                        ->where('customer_profiles.drm_id', $u->id)
                        ->whereBetween('stock_outs.sold_date', [$startDate, $endDate])
                        ->sum('stock_outs.qty');
                    
                    $customerCount = \App\Models\CustomerProfile::where('drm_id', $u->id)->count();
                    
                    // Sum targets of all customers under this DRM
                    $drmCustomers = \App\Models\CustomerProfile::where('drm_id', $u->id)->pluck('user_id');
                    $drmTarget = 0;
                    foreach ($drmCustomers as $cid) {
                        $drmTarget += $calculateTarget($cid);
                    }
                    
                    return [
                        'drm_name'       => $u->name,
                        'total_qty'      => (int)$totalQty,
                        'customer_count' => $customerCount,
                        'target'         => $drmTarget,
                        'achievement'    => $drmTarget > 0 ? round(($totalQty / $drmTarget) * 100, 1) : 0,
                    ];
                })->sortByDesc('total_qty')->values();

            // 6. Target vs Actual
            $targetVsActual = User::where('role', 'customer')
                ->with(['customerProfile'])
                ->get()
                ->map(function($u) use ($startDate, $endDate, $calculateTarget) {
                    $actual = StockOut::where('buyer_id', $u->id)
                        ->whereBetween('sold_date', [$startDate, $endDate])
                        ->sum('qty');
                    
                    $target = $calculateTarget($u->id);
                    
                    return [
                        'user_id'       => $u->id,
                        'customer_name' => $u->name,
                        'areas'         => $u->areas->pluck('name')->implode(', '),
                        'target'        => $target,
                        'actual'        => (int)$actual,
                        'achievement'   => $target > 0 ? round(($actual / $target) * 100, 1) : 0
                    ];
                })
                ->sortByDesc('actual')
                ->values()
                ->take(10); // Display top 10 for performance, or all if needed

            // 7. Sales Trends
            $salesTrends = StockOut::whereYear('sold_date', Carbon::now()->year)
                ->whereNotNull('sold_date')
                ->select(DB::raw('CAST(EXTRACT(MONTH FROM sold_date) AS INTEGER) as month'), DB::raw('SUM(qty) as total_qty'))
                ->groupBy('month')
                ->orderBy('month')
                ->get()
                ->map(function($item) {
                    $m = (int)$item->month;
                    return [
                        'month_name' => date('M', mktime(0, 0, 0, $m, 10)),
                        'total_qty'  => (int)$item->total_qty
                    ];
                });

            // 8. Area Performance
            $areaPerformance = \App\Models\Area::all()->map(function($area) use ($startDate, $endDate, $calculateTarget) {
                $actual = StockOut::join('users', 'stock_outs.buyer_id', '=', 'users.id')
                    ->where('users.area_id', $area->id)
                    ->whereBetween('stock_outs.sold_date', [$startDate, $endDate])
                    ->sum('qty');
                
                $areaCustomers = User::where('role', 'customer')->whereHas('areas', function($q) use ($area) {
                    $q->where('areas.id', $area->id);
                })->pluck('id');

                $target = 0;
                foreach ($areaCustomers as $cid) {
                    $target += $calculateTarget($cid);
                }

                return [
                    'area_name'   => $area->name,
                    'target'      => $target,
                    'actual'      => (int)$actual,
                    'achievement' => $target > 0 ? round(($actual / $target) * 100, 1) : 0
                ];
            })->sortByDesc('actual')->values();

            return response()->json([
                'brand_composition'    => $brandComposition,
                'sku_composition'      => $skuComposition,
                'customer_leaderboard' => $customerLeaderboard,
                'geo_composition'      => $geoComposition,
                'drm_leaderboard'      => $drmLeaderboard,
                'target_vs_actual'     => $targetVsActual,
                'sales_trends'         => $salesTrends,
                'area_performance'     => $areaPerformance,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error fetching analytics',
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString()
            ], 500);
        }
    }

    /**
     * Get detailed DRM target tracking.
     */
    public function drmTargets(Request $request)
    {
        $user = $request->user();
        
        $drmId = $request->input('drm_id');
        if (!$user->isGod() && $user->role !== 'direktur') {
            // DRM can only view themselves
            $drmId = $user->id;
        }
        
        if (!$drmId) {
            return response()->json([]);
        }
        
        $month = (int)$request->input('month', date('n'));
        $year = (int)$request->input('year', date('Y'));
        
        $customers = User::where('role', 'customer')
            ->whereHas('customerProfile', function($q) use ($drmId) {
                $q->where('drm_id', $drmId);
            })
            ->get();
            
        $data = collect();
        
        foreach ($customers as $c) {
            $profile = $c->customerProfile;
            $hasEnerbion = $profile ? ($profile->brand_enerbion ?? true) : true;
            $hasXinergy = $profile ? ($profile->brand_xinergy ?? false) : false;
            
            $brands = [];
            if ($hasEnerbion) $brands[] = 'Enerbion';
            if ($hasXinergy) $brands[] = 'Xinergy';
            
            foreach ($brands as $brand) {
                $targetRecord = \App\Models\CustomerMonthlyTarget::where('customer_id', $c->id)
                    ->where('year', $year)
                    ->where('brand', $brand)
                    ->first();
                    
                $targetBulanIni = $targetRecord ? $targetRecord->{"m{$month}"} : 0;
                $targetTahunan = $targetRecord ? (
                    $targetRecord->m1 + $targetRecord->m2 + $targetRecord->m3 +
                    $targetRecord->m4 + $targetRecord->m5 + $targetRecord->m6 +
                    $targetRecord->m7 + $targetRecord->m8 + $targetRecord->m9 +
                    $targetRecord->m10 + $targetRecord->m11 + $targetRecord->m12
                ) : 0;
                
                $actualBulanIni = \App\Models\StockOut::where('buyer_id', $c->id)
                    ->whereYear('sold_date', $year)
                    ->whereMonth('sold_date', $month)
                    ->whereHas('product', function ($q) use ($brand) {
                        $q->where('brand', $brand);
                    })
                    ->sum('qty');
                    
                $actualTahunan = \App\Models\StockOut::where('buyer_id', $c->id)
                    ->whereYear('sold_date', $year)
                    ->whereHas('product', function ($q) use ($brand) {
                        $q->where('brand', $brand);
                    })
                    ->sum('qty');
                    
                $data->push([
                    'customer_name' => $c->name,
                    'brand' => $brand,
                    'target_bulan_ini' => (int)$targetBulanIni,
                    'actual_bulan_ini' => (int)$actualBulanIni,
                    'achievement_bulan_ini' => $targetBulanIni > 0 ? round(($actualBulanIni / $targetBulanIni) * 100, 1) : 0,
                    
                    'target_tahunan' => (int)$targetTahunan,
                    'actual_tahunan' => (int)$actualTahunan,
                    'achievement_tahunan' => $targetTahunan > 0 ? round(($actualTahunan / $targetTahunan) * 100, 1) : 0,
                ]);
            }
        }
        
        return response()->json($data);
    }
}
