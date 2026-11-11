<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        if ($request->has('flat')) {
            $query = PurchaseOrder::with('product');
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }
            return response()->json([
                'data' => $query->orderByDesc('created_at')->get()
            ]);
        }

        $query = PurchaseOrder::select('po_number', \Illuminate\Support\Facades\DB::raw('MAX(created_at) as created_at'), \Illuminate\Support\Facades\DB::raw('MAX(status) as status'), \Illuminate\Support\Facades\DB::raw('COUNT(id) as total_items'))
            ->groupBy('po_number');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        if ($request->has('month') && $request->has('year')) {
            $query->whereMonth('created_at', $request->month)
                  ->whereYear('created_at', $request->year);
        }

        return response()->json($query->orderByDesc('created_at')->paginate(50));
    }

    public function monthlySummary(Request $request)
    {
        $summary = PurchaseOrder::select(
            \Illuminate\Support\Facades\DB::raw('CAST(EXTRACT(YEAR FROM created_at) AS INTEGER) as year'),
            \Illuminate\Support\Facades\DB::raw('CAST(EXTRACT(MONTH FROM created_at) AS INTEGER) as month'),
            \Illuminate\Support\Facades\DB::raw('COUNT(DISTINCT po_number) as total_pos'),
            \Illuminate\Support\Facades\DB::raw('COUNT(id) as total_items')
        )->groupByRaw('EXTRACT(YEAR FROM created_at), EXTRACT(MONTH FROM created_at)')
         ->orderByRaw('EXTRACT(YEAR FROM created_at) DESC, EXTRACT(MONTH FROM created_at) DESC')
         ->get();

        return response()->json($summary);
    }

    public function showByPoNumber($poNumber)
    {
        $items = PurchaseOrder::with(['product', 'creator'])
            ->where('po_number', $poNumber)
            ->get();
        return response()->json($items);
    }

    /**
     * Manual PO creation by Direktur/Accounting.
     * POST /purchase-orders
     */
    public function store(Request $request)
    {
        $request->validate([
            'po_number'  => 'nullable|string|max:100|unique:purchase_orders,po_number',
            'product_id' => [
                'required', 'exists:products,id',
                function ($attribute, $value, $fail) {
                    if (Product::find($value)?->status === Product::STATUS_DISCONTINUED) {
                        $fail('Produk sudah didiscontinue dan tidak dapat di-PO.');
                    }
                },
            ],
            'qty'        => 'required|integer|min:1',
        ]);

        $po = PurchaseOrder::create([
            'po_number'  => $request->po_number ?? PurchaseOrder::generatePONumber(),
            'product_id' => $request->product_id,
            'qty'        => $request->qty,
            'status'     => 'GENERATED',
            'created_by' => $request->user()->id,
        ]);

        // Record Audit Log
        \App\Models\AuditLog::record(
            'created',
            'Purchase Orders',
            "Membuat Purchase Order #{$po->po_number} (Unit: {$po->product?->name})",
            [],
            $po->toArray(),
            $po->id
        );

        return response()->json($po->load(['product', 'creator']), 201);
    }

    public function generate(Request $request)
    {
        $request->validate([
            'product_id' => [
                'required', 'exists:products,id',
                function ($attribute, $value, $fail) {
                    if (Product::find($value)?->status === Product::STATUS_DISCONTINUED) {
                        $fail('Produk sudah didiscontinue dan tidak dapat di-PO.');
                    }
                },
            ],
            'qty' => 'required|integer|min:1',
            'supplier_name' => 'nullable|string',
        ]);

        $po = PurchaseOrder::create([
            'po_number' => PurchaseOrder::generatePONumber(),
            'product_id' => $request->product_id,
            'qty' => $request->qty,
            'supplier_name' => $request->supplier_name ?? 'Supplier',
            'status' => 'GENERATED',
            'created_by' => $request->user()->id,
        ]);

        // Record Audit Log
        \App\Models\AuditLog::record(
            'created',
            'Purchase Orders',
            "Generate Purchase Order #{$po->po_number} (Unit: {$po->product?->name})",
            [],
            $po->toArray(),
            $po->id
        );

        return response()->json($po->load(['product', 'creator']), 201);
    }

    public function generatorPreview(Request $request)
    {
        $month = $request->input('month', now()->month);
        $year = $request->input('year', now()->year);


        $products = Product::withCount(['inventoryItems' => function ($q) {
            $q->where('status', 'AVAILABLE');
        }])
            ->where('status', '!=', Product::STATUS_DISCONTINUED)
            ->get();

        $preview = [];

        foreach ($products as $product) {
            // SO per month: 6 periods (1 selected month + 5 previous months), oldest -> newest
            $periodBase = \Carbon\Carbon::createFromDate($year, $month, 1);
            $soPeriods = [];
            for ($i = 5; $i >= 0; $i--) {
                $period = $periodBase->copy()->subMonths($i);
                $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                $soPeriods[] = [
                    'year'  => $period->year,
                    'month' => $period->month,
                    'label' => $monthNames[$period->month - 1] . ' ' . substr($period->format('Y'), -2),
                    'so'    => \App\Models\SalesOrder::where('product_id', $product->id)
                        ->where('status', '!=', 'CANCELLED')
                        ->whereYear('created_at', $period->year)
                        ->whereMonth('created_at', $period->month)
                        ->sum('qty'),
                ];
            }
            $soBulanan = $soPeriods[5]['so'];

            // Average Sales (Past 6 months before selected month/year divided by 6)
            $endDate = \Carbon\Carbon::createFromDate($year, $month, 1)->endOfMonth();
            $startDate = $endDate->copy()->subMonths(6)->startOfMonth();
            
            $pastSales = \App\Models\SalesOrder::where('product_id', $product->id)
                ->where('status', '!=', 'CANCELLED')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('qty');
            $avgSales = ceil($pastSales / 6);

            // If 0, fallback to target monthly or 1
            if ($avgSales == 0) $avgSales = $product->target_monthly ?? 1;

            // Velocity / Category based on soBulanan
            $category = 'SLOW';
            if ($soBulanan >= 50) {
                $category = 'FAST';
            } elseif ($soBulanan >= 15) {
                $category = 'MEDIUM';
            }

            // Get up to 3 active purchase orders
            $activePOs = PurchaseOrder::where('product_id', $product->id)
                ->latest()
                ->take(3)
                ->get();
            
            $po1 = $activePOs->count() > 0 ? $activePOs[0]->qty : 0;
            $po2 = $activePOs->count() > 1 ? $activePOs[1]->qty : 0;
            $po3 = $activePOs->count() > 2 ? $activePOs[2]->qty : 0;

            $preview[] = [
                'product_id' => $product->id,
                'part_code' => $product->sn_code ?? $product->sku ?? 'SN-UNKNOWN',
                'part_name' => $product->name,
                'so_bulanan' => $soBulanan,
                'so_periods' => $soPeriods,
                'avg_sales' => $avgSales,
                'moving_category' => $category,
                'inventory' => $product->inventory_items_count,
                'po_1' => $po1,
                'po_2' => $po2,
                'po_3' => $po3,
            ];
        }

        return response()->json($preview);
    }

    public function storeFromGenerator(Request $request)
    {
        $request->validate([
            'orders' => 'required|array',
            'orders.*.product_id' => 'required|exists:products,id',
            'orders.*.qty_ordered' => 'required|numeric|min:1',
        ]);

        $created = [];
        $poNumber = PurchaseOrder::generatePONumber();
        foreach ($request->orders as $order) {
            // Skip products discontinued after the preview was generated
            if (Product::find($order['product_id'])?->status === Product::STATUS_DISCONTINUED) {
                continue;
            }

            $po = PurchaseOrder::create([
                'po_number' => $poNumber,
                'product_id' => $order['product_id'],
                'qty' => $order['qty_ordered'],
                'status' => 'GENERATED',
                'created_by' => $request->user()->id,
            ]);
            $created[] = $po;
        }

        // Record Audit Log
        \App\Models\AuditLog::record(
            'created',
            'Purchase Orders',
            "Generate Bulk PO #{$poNumber} dari formula MRP (" . count($created) . " item)",
            [],
            ['po_number' => $poNumber, 'items_count' => count($created)],
            0
        );

        return response()->json([
            'message' => 'PO Successfully generated from MRP formula.',
            'created' => $created
        ]);
    }
}
