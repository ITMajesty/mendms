<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\StockIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockInController extends Controller
{
    public function index(Request $request)
    {
        $query = StockIn::with(['product', 'creator']);

        if ($request->has('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        $stockIns = $query->latest()->get();

        // Safety metadata for delete/edit UI (free units, usage traces, return origin)
        $allItems = \App\Models\InventoryItem::whereIn('stock_in_id', $stockIns->pluck('id'))
            ->select('id', 'stock_in_id', 'status')
            ->get();
        $itemsByStockIn = $allItems->groupBy('stock_in_id');

        $usedItemIds = collect();
        if ($allItems->isNotEmpty()) {
            $ids = $allItems->pluck('id');
            $usedItemIds = $usedItemIds
                ->merge(\App\Models\Claim::whereIn('inventory_item_id', $ids)->pluck('inventory_item_id'))
                ->merge(\App\Models\Claim::whereIn('replacement_item_id', $ids)->pluck('replacement_item_id'))
                ->merge(\App\Models\InventoryItem::whereIn('replacement_for_item_id', $ids)->pluck('replacement_for_item_id'))
                ->merge(DB::table('delivery_order_items')->whereIn('inventory_item_id', $ids)->pluck('inventory_item_id'))
                ->merge(DB::table('stock_out_items')->whereIn('inventory_item_id', $ids)->pluck('inventory_item_id'))
                ->merge(DB::table('claim_replacements')->where(function ($q) use ($ids) {
                    $q->whereIn('old_inventory_item_id', $ids)->orWhereIn('new_inventory_item_id', $ids);
                })->get()->flatMap(fn ($r) => [$r->old_inventory_item_id, $r->new_inventory_item_id]))
                ->unique()
                ->filter();
        }

        $returnNumbers = \App\Models\ReturnOrder::whereIn('stock_in_id', $stockIns->pluck('id'))
            ->pluck('return_number', 'stock_in_id');

        foreach ($stockIns as $si) {
            $items = $itemsByStockIn->get($si->id, collect());
            $si->total_units = $items->count();
            $si->available_units = $items->where('status', 'AVAILABLE')->count();
            $si->has_usage = $items->pluck('id')->intersect($usedItemIds)->isNotEmpty();
            $si->return_order_number = $returnNumbers[$si->id] ?? null;
        }

        return response()->json($stockIns);
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id'     => 'required_without_all:po_id,bulk_po_number,items|exists:products,id',
            'po_id'          => 'nullable|exists:purchase_orders,id',
            'bulk_po_number' => 'nullable|string|max:100',
            'qty'            => 'required_without_all:bulk_po_number,items|integer|min:1',
            'source'         => 'required|string|max:255',
            'received_date'  => 'required|date',
            'po_number'      => 'nullable|string|max:100',
            'document'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'photo'          => 'nullable|image|max:2048',
            'notes'          => 'nullable|string',
            'items'          => 'nullable|string',
        ]);

        $documentPath = $request->hasFile('document') ? $request->file('document')->store('stock-in-docs', 'public') : null;
        $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('stock-in-photos', 'public') : null;

        if ($request->bulk_po_number) {
            $poItems = \App\Models\PurchaseOrder::with('product')
                ->where('po_number', $request->bulk_po_number)
                ->where('status', 'GENERATED')
                ->get();

            if ($poItems->isEmpty()) {
                return response()->json(['message' => 'Tidak ada item PO yang tersedia untuk diimport dari nomor PO ini.'], 400);
            }

            DB::transaction(function () use ($request, $poItems, $documentPath, $photoPath) {
                foreach ($poItems as $po) {
                    $product = $po->product;
                    $stockIn = StockIn::create([
                        'product_id'    => $product->id,
                        'qty'           => $po->qty,
                        'source'        => $request->source,
                        'po_number'     => $po->po_number,
                        'received_date' => $request->received_date,
                        'document_path' => $documentPath,
                        'photo'         => $photoPath,
                        'created_by'    => $request->user()->id,
                        'notes'         => $request->notes,
                    ]);

                    $po->update(['status' => 'CONFIRMED']);

                    $prefix  = $product->getInvoicePrefix();
                    $nextNum = $product->getNextInvoiceNumber();

                    for ($i = 0; $i < $po->qty; $i++) {
                        InventoryItem::create([
                            'product_id'     => $product->id,
                            'invoice_number' => '-',
                            'serial_number'  => '-',
                            'status'         => 'AVAILABLE',
                            'stock_in_id'    => $stockIn->id,
                        ]);
                    }
                }

                // Record Audit Log for Bulk PO
                \App\Models\AuditLog::record(
                    'created',
                    'Stock In',
                    "Import Massal PO #{$request->bulk_po_number} (" . count($poItems) . " SKU, Total Qty diproses)",
                    [],
                    ['bulk_po_number' => $request->bulk_po_number, 'source' => $request->source, 'total_items' => count($poItems)],
                    0
                );

                // Auto-allocate HOLD DOs for each product processed
                foreach ($poItems as $po) {
                    $this->autoAllocateHoldDOs($po->product_id);
                }
            });

            return response()->json(['message' => count($poItems) . ' item dari PO ' . $request->bulk_po_number . ' berhasil diimport.'], 201);
        }
        // --- Multi Product Repeater Logic ---
        if ($request->items) {

            $items = json_decode($request->items, true);

            if (!is_array($items) || empty($items)) {
                return response()->json([
                    'message' => 'Data produk kosong.'
                ], 400);
            }


            DB::transaction(function () use ($request, $items, $documentPath, $photoPath) {

                foreach ($items as $item) {

                    $product = Product::findOrFail($item['product_id']);
                    $qty = (int) $item['qty'];


                    $stockIn = StockIn::create([
                        'product_id'    => $product->id,
                        'qty'           => $qty,
                        'source'        => $request->source,
                        'po_number'     => $request->po_number,
                        'received_date' => $request->received_date,
                        'document_path' => $documentPath,
                        'photo'         => $photoPath,
                        'created_by'    => $request->user()->id,
                        'notes'         => $request->notes,
                    ]);


                    for ($i = 0; $i < $qty; $i++) {

                        InventoryItem::create([
                            'product_id'     => $product->id,
                            'invoice_number' => '-',
                            'serial_number'  => '-',
                            'status'         => 'AVAILABLE',
                            'stock_in_id'    => $stockIn->id,
                        ]);

                    }


                    \App\Models\AuditLog::record(
                        'created',
                        'Stock In',
                        "Stock In Multi: {$qty} Unit {$product->name} dari {$request->source}",
                        [],
                        $stockIn->toArray(),
                        $stockIn->id
                    );


                    $this->autoAllocateHoldDOs($product->id);
                }

            });


            return response()->json([
                'message' => count($items) . ' produk berhasil ditambahkan ke inventory.'
            ], 201);
        }

        // --- Original Single Item Logic ---
        $po = null;
        if ($request->po_id) {
            $po = \App\Models\PurchaseOrder::with('product')->findOrFail($request->po_id);
            $product = $po->product;
        } else {
            $product = Product::findOrFail($request->product_id);
        }

        DB::transaction(function () use ($request, $product, $documentPath, $photoPath, $po) {
            $stockIn = StockIn::create([
                'product_id'    => $product->id,
                'qty'           => $request->qty,
                'source'        => $request->source,
                'po_number'     => $request->po_number ?? ($request->po_id ? $po->po_number : null),
                'received_date' => $request->received_date,
                'document_path' => $documentPath,
                'photo'         => $photoPath,
                'created_by'    => $request->user()->id,
                'notes'         => $request->notes,
            ]);

            if ($request->po_id && isset($po)) {
                $po->update(['status' => 'CONFIRMED']);
            }

            $prefix  = $product->getInvoicePrefix();
            $nextNum = $product->getNextInvoiceNumber();

            for ($i = 0; $i < $request->qty; $i++) {
                InventoryItem::create([
                    'product_id'     => $product->id,
                    'invoice_number' => '-',
                    'serial_number'  => '-',
                    'status'         => 'AVAILABLE',
                    'stock_in_id'    => $stockIn->id,
                ]);
            }

            // Record Audit Log
            \App\Models\AuditLog::record(
                'created',
                'Stock In',
                "Stock In Manual: {$request->qty} Unit {$product->name} dari {$request->source}",
                [],
                $stockIn->toArray(),
                $stockIn->id
            );

            // Auto-allocate HOLD DOs for this product
            $this->autoAllocateHoldDOs($product->id);
        });

        return response()->json([
            'message' => "{$request->qty} unit {$product->name} berhasil ditambahkan ke inventory.",
        ], 201);
    }
    public function update(Request $request, StockIn $stockIn)
    {
        $user = $request->user();
        if (!in_array(strtolower($user->role), ['superadmin', 'developer'])) {
            return response()->json(['message' => 'Hanya Superadmin dan Developer yang dapat mengubah data Stock In.'], 403);
        }

        $oldValues = $stockIn->toArray();
        $validated = $request->validate([
            'qty'           => 'sometimes|integer|min:1',
            'source'        => 'sometimes|string|max:255',
            'received_date' => 'sometimes|date',
            'notes'         => 'nullable|string',
            'po_number'     => 'nullable|string|max:100',
            'edit_reason'   => 'required|string|max:255',
        ]);

        // Qty sync plan: keep inventory_items consistent with the new qty.
        // Reduce -> cut newest AVAILABLE units. Increase -> create new AVAILABLE units.
        $unitsToAdd = 0;
        $unitsToCut = collect();
        if (array_key_exists('qty', $validated)) {
            $newQty      = (int) $validated['qty'];
            $linkedCount = $stockIn->inventoryItems()->count();

            if ($newQty > $linkedCount) {
                $unitsToAdd = $newQty - $linkedCount;
            } elseif ($newQty < $linkedCount) {
                $excess = $linkedCount - $newQty;

                $unitsToCut = $stockIn->inventoryItems()
                    ->where('status', 'AVAILABLE')
                    ->orderByDesc('id')
                    ->limit($excess)
                    ->get();

                if ($unitsToCut->count() < $excess) {
                    return response()->json([
                        'message' => "Qty tidak dapat dikurangi menjadi {$newQty}. Perlu memotong {$excess} unit, tetapi hanya " . $unitsToCut->count() . " unit yang masih AVAILABLE (sisanya SOLD/HOLD/terpakai).",
                    ], 422);
                }
            }
        }

        DB::transaction(function () use ($stockIn, $validated, $unitsToAdd, $unitsToCut) {
            $stockIn->update($validated);

            if ($unitsToAdd > 0) {
                for ($i = 0; $i < $unitsToAdd; $i++) {
                    InventoryItem::create([
                        'product_id'     => $stockIn->product_id,
                        'invoice_number' => '-',
                        'serial_number'  => '-',
                        'status'         => 'AVAILABLE',
                        'stock_in_id'    => $stockIn->id,
                    ]);
                }
            }

            if ($unitsToCut->isNotEmpty()) {
                InventoryItem::whereIn('id', $unitsToCut->pluck('id'))->delete();
            }
        });

        // Record Audit Log
        \App\Models\AuditLog::record(
            'updated',
            'Stock In',
            "Mengubah data Stock In #{$stockIn->id} untuk produk {$stockIn->product?->name}",
            $oldValues,
            $stockIn->fresh()->toArray(),
            $stockIn->id
        );

        return response()->json($stockIn);
    }

    /**
     * DELETE /stock-ins/{stockIn}
     * Quick-fix deletion of a wrongly-entered Stock In.
     * Only allowed when EVERY linked unit is still AVAILABLE and has no trace
     * in claims, DOs, sales, replacements, or scrap. Hard-deletes the units
     * and the record inside a transaction, leaving a full audit snapshot.
     */
    public function destroy(Request $request, StockIn $stockIn)
    {
        $user = $request->user();
        if (!in_array(strtolower($user->role), ['superadmin', 'developer'])) {
            return response()->json(['message' => 'Hanya Superadmin dan Developer yang dapat menghapus Stock In.'], 403);
        }

        $items   = $stockIn->inventoryItems;
        $itemIds = $items->pluck('id');

        // Guard 1: every unit must still be free
        $busyUnits = $items->filter(fn ($i) => $i->status !== 'AVAILABLE');

        // Guard 2: no referential traces anywhere
        $traces = [];
        if ($itemIds->isNotEmpty()) {
            if (\App\Models\Claim::whereIn('inventory_item_id', $itemIds)->exists()) {
                $traces[] = 'klaim (sebagai unit yang diklaim)';
            }
            if (\App\Models\Claim::whereIn('replacement_item_id', $itemIds)->exists()) {
                $traces[] = 'klaim (sebagai unit pengganti)';
            }
            if (\App\Models\InventoryItem::whereIn('replacement_for_item_id', $itemIds)->exists()) {
                $traces[] = 'penggantian unit lain';
            }
            if (DB::table('delivery_order_items')->whereIn('inventory_item_id', $itemIds)->exists()) {
                $traces[] = 'Delivery Order';
            }
            if (DB::table('stock_out_items')->whereIn('inventory_item_id', $itemIds)->exists()) {
                $traces[] = 'transaksi penjualan (Stock Out)';
            }
            if (DB::table('claim_replacements')->where(function ($q) use ($itemIds) {
                $q->whereIn('old_inventory_item_id', $itemIds)->orWhereIn('new_inventory_item_id', $itemIds);
            })->exists()) {
                $traces[] = 'riwayat penggantian klaim';
            }
        }

        if ($busyUnits->isNotEmpty() || !empty($traces)) {
            $reasons = [];
            if ($busyUnits->isNotEmpty()) {
                $reasons[] = "{$busyUnits->count()} unit tidak lagi AVAILABLE (" . $busyUnits->groupBy('status')->keys()->implode(', ') . ')';
            }
            foreach ($traces as $t) {
                $reasons[] = "tercatat di {$t}";
            }

            return response()->json([
                'message' => 'Stock In tidak dapat dihapus karena sudah terpakai: ' . implode('; ', $reasons) . '.',
            ], 422);
        }

        $returnOrderNumber = \App\Models\ReturnOrder::where('stock_in_id', $stockIn->id)->value('return_number');
        $oldValues = array_merge($stockIn->toArray(), [
            'product_name'        => $stockIn->product?->name,
            'units_deleted'       => $items->count(),
            'return_order_number' => $returnOrderNumber,
        ]);

        DB::transaction(function () use ($stockIn, $oldValues, $returnOrderNumber) {
            \App\Models\InventoryItem::where('stock_in_id', $stockIn->id)->delete();
            $stockIn->delete();

            \App\Models\AuditLog::record(
                'deleted',
                'Stock In',
                'Menghapus Stock In #' . $oldValues['id']
                    . ($returnOrderNumber ? " (origin Return Order #{$returnOrderNumber})" : '')
                    . ": {$oldValues['qty']} unit {$oldValues['product_name']} dari {$oldValues['source']}",
                $oldValues,
                [],
                $oldValues['id']
            );
        });

        return response()->json([
            'message' => "Stock In #{$stockIn->id} beserta {$items->count()} unit inventory berhasil dihapus permanen."
                . ($returnOrderNumber ? " Catatan: stock-in ini berasal dari Return Order #{$returnOrderNumber}; riwayat retur tetap ada, tetapi stoknya tidak lagi terlacak di sistem." : ''),
        ]);
    }

    /**
     * POST /stock-ins/import-csv
     * Import produk baru dari CSV atau XLSX.
     *
     * Format kolom (sesuai file PT. Majesty Enerbion Nusantara ProductExport):
     *   Nama Produk | Kode | Stok | Satuan | Harga Jual | Stok Min | Kategori
     *
     * Baris pertama dianggap header dan dilewati jika tidak parseable sebagai angka.
     * Jika produk (berdasarkan Kode) belum ada, otomatis dibuat baru.
     * Jika sudah ada, qty stok ditambahkan ke produk yang ada.
     */
    public function importCsv(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:2048',
            'received_date' => 'nullable|date',
        ]);

        $receivedDate = $request->input('received_date', now()->toDateString());

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (in_array($extension, ['xlsx', 'xls'])) {
            if (!class_exists('ZipArchive')) {
                return response()->json([
                    'message' => 'Fitur PHP ZipArchive tidak aktif di komputer Anda. Silakan simpan (Save As) file Excel Anda sebagai format .csv (Comma Separated Values) lalu upload kembali, atau aktifkan extension=zip di php.ini Anda.'
                ], 422);
            }
            $rows = $this->parseXlsx($file->getRealPath());
        } else {
            $rows = $this->parseCsv($file->getRealPath());
        }

        if (empty($rows)) {
            return response()->json(['message' => 'File kosong atau format tidak dikenali.'], 422);
        }

        $results = [
            'success' => [],
            'errors' => [],
            'created_products' => [],
            'total_units' => 0
        ];

        // Helper untuk membersihkan angka (1.988.000,00 -> 1988000)
        $cleanNum = function($val) {
            if (is_numeric($val)) return (int)$val;
            $clean = preg_replace('/[^0-9,]/', '', (string)$val);
            $clean = str_replace(',', '.', $clean);
            return (int)round((float)$clean);
        };

        $affectedProductIds = [];
        DB::transaction(function () use ($rows, $request, &$results, $cleanNum, &$affectedProductIds, $receivedDate) {
            foreach ($rows as $rowNum => $cols) {
                $lineNum = $rowNum + 2;

                // Mapping kolom berdasarkan nama header
                $productName = $cols['name'] ?? $cols['namaproduk'] ?? $cols['namabarang'] ?? $cols['nama'] ?? $cols['description'] ?? ($cols[0] ?? '');
                $productCode = $cols['productcode'] ?? $cols['kodeproduk'] ?? $cols['kode'] ?? $cols['partnumber'] ?? ($cols[1] ?? '');
                $stokRaw     = $cols['stock'] ?? $cols['stok'] ?? $cols['qty'] ?? $cols['quantity'] ?? ($cols[2] ?? 0);
                $kategori    = $cols['productcategory'] ?? $cols['kategori'] ?? $cols['category'] ?? ($cols[7] ?? 'Car Battery');
                $stokMinRaw  = $cols['minimumstock'] ?? $cols['minimunstock'] ?? $cols['stokmin'] ?? ($cols[6] ?? 10);

                $qty = $cleanNum($stokRaw);
                $stokMin = $cleanNum($stokMinRaw);

                if (empty($productCode) || empty($productName)) {
                    // Skip jika header atau baris kosong
                    if ($rowNum === 0) continue;
                    $results['errors'][] = "Baris {$lineNum}: Nama atau Kode produk kosong.";
                    continue;
                }

                // Cari atau buat produk
                $product = Product::where('sn_code', $productCode)->first();
                if (!$product) {
                    $garansiMap = ['Motor Battery' => 6, 'DC Battery' => 12, 'MF Battery' => 18];
                    $warranty = 12;
                    foreach ($garansiMap as $key => $val) {
                        if (str_contains(strtolower($kategori), strtolower($key))) {
                            $warranty = $val;
                            break;
                        }
                    }

                    $brand = 'Lainnya';
                    foreach (\App\Models\Brand::orderBy('name')->get() as $b) {
                        if (stripos($productName, $b->name) !== false) {
                            $brand = $b->name;
                            break;
                        }
                    }

                    $product = Product::create([
                        'name'            => $productName,
                        'sn_code'         => $productCode,
                        'category'        => $kategori,
                        'brand'           => $brand,
                        'warranty_months' => $warranty,
                        'min_stock'       => $stokMin ?: 10,
                        'description'     => $productName,
                    ]);
                    $results['created_products'][] = $product->name;
                }

                $affectedProductIds[$product->id] = true;

                if ($qty <= 0) {
                    $results['success'][] = "Baris {$lineNum}: {$product->name} terdaftar (Stok 0).";
                    continue;
                }

                // Buat data Stock In
                $stockIn = StockIn::create([
                    'product_id'    => $product->id,
                    'qty'           => $qty,
                    'source'        => 'Import Excel',
                    'received_date' => $receivedDate,
                    'created_by'    => $request->user()->id,
                    'notes'         => "Import via Excel (Baris {$lineNum})",
                ]);

                // Generate Inventory Items
                $prefix  = $product->getInvoicePrefix();
                $nextNum = $product->getNextInvoiceNumber();

                // Tambahkan serial number (InventoryItem) secara BULK untuk kecepatan
                $inventoryData = [];
                for ($i = 0; $i < $qty; $i++) {
                    $inventoryData[] = [
                        'product_id'     => $product->id,
                        'invoice_number' => '-',
                        'serial_number'  => '-',
                        'status'         => 'AVAILABLE',
                        'stock_in_id'    => $stockIn->id,
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ];

                    // Insert setiap 100 data agar tidak overload memory
                    if (count($inventoryData) >= 100) {
                        InventoryItem::insert($inventoryData);
                        $inventoryData = [];
                    }
                }
                if (!empty($inventoryData)) {
                    InventoryItem::insert($inventoryData);
                }

                $results['total_units'] += $qty;
                $results['success'][] = "Baris {$lineNum}: {$qty} unit {$product->name} berhasil diimport.";
            }

            // Record Audit Log for Excel Import
            \App\Models\AuditLog::record(
                'created',
                'Stock In',
                "Import stok dari Excel/CSV: {$results['total_units']} unit baterai diproses.",
                [],
                ['total_units' => $results['total_units'], 'rows_count' => count($rows)],
                0
            );

            // Auto-allocate HOLD DOs for all affected products
            foreach (array_keys($affectedProductIds) as $pid) {
                $this->autoAllocateHoldDOs($pid);
            }
        });

        $successCount = count($results['success']);
        return response()->json([
            'message' => "Import Berhasil! {$successCount} baris produk (" . $results['total_units'] . " unit baterai) telah diproses.",
            'success' => $results['success'],
            'errors'  => $results['errors'],
            'created' => $results['created_products']
        ]);
    }

    // ── CSV Parser ──────────────────────────────────────────────────────────────

    private function parseCsv(string $path): array
    {
        $content = file_get_contents($path);
        $firstLine = strtok($content, "\n");
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $lines = array_filter(explode("\n", $content), function($l) {
            return trim(preg_replace('/[,;"]/', '', $l)) !== '';
        });
        $rows  = [];
        $headers = [];
        $isFirst = true;

        foreach ($lines as $line) {
            $cols = array_map('trim', str_getcsv($line, $delimiter));

            if ($isFirst) {
                $isFirst = false;
                $firstColClean = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $cols[0] ?? ''));
                if (preg_match('/^(name|nama|no|kode|part|produk|merek)/i', $firstColClean)) {
                    $headers = array_map(function($h) { return strtolower(preg_replace('/[^A-Za-z0-9]/', '', $h)); }, $cols);
                    continue;
                }
            }

            if (!empty($headers) && count($headers) == count($cols)) {
                $rows[] = array_combine($headers, $cols);
            } else {
                $rows[] = $cols;
            }
        }

        return $rows;
    }

    // ── XLSX Parser (native, no library needed) ─────────────────────────────────

    private function parseXlsx(string $path): array
    {
        $rows = [];
        try {
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) return [];

            $sharedStrings = [];
            $ssXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($ssXml) {
                $ss = new \SimpleXMLElement($ssXml);
                $ss->registerXPathNamespace('ns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                foreach ($ss->xpath('//ns:si') as $si) {
                    $text = '';
                    foreach ($si->xpath('.//ns:t') as $t) { $text .= (string) $t; }
                    $sharedStrings[] = $text;
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();
            if (!$sheetXml) return [];

            $sheet = new \SimpleXMLElement($sheetXml);
            $sheet->registerXPathNamespace('ns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

            $isFirst = true;
            $headers = [];
            foreach ($sheet->xpath('//ns:row') as $row) {
                $rowData = [];
                $expectedCol = 1;

                foreach ($row->xpath('ns:c') as $cell) {
                    $r = (string)$cell['r'];
                    preg_match('/([A-Z]+)/', $r, $matches);
                    $colName = $matches[1] ?? 'A';

                    $actualCol = 0;
                    for ($i = 0; $i < strlen($colName); $i++) {
                        $actualCol = $actualCol * 26 + (ord($colName[$i]) - ord('A') + 1);
                    }

                    while ($expectedCol < $actualCol) {
                        $rowData[] = '';
                        $expectedCol++;
                    }

                    $type  = (string) ($cell['t'] ?? '');
                    $value = (string) ($cell->v ?? '');
                    if ($type === 's') {
                        $value = $sharedStrings[(int) $value] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = (string) ($cell->is->t ?? '');
                    }
                    $rowData[] = $value;
                    $expectedCol++;
                }

                if (empty(array_filter($rowData))) continue;

                if ($isFirst) {
                    $isFirst = false;
                    $firstColClean = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $rowData[0] ?? ''));
                    if (preg_match('/^(name|nama|no|kode|part|produk|merek)/i', $firstColClean)) {
                        $headers = array_map(function($h) {
                            return strtolower(preg_replace('/[^A-Za-z0-9]/', '', $h));
                        }, $rowData);
                        continue;
                    }
                }

                if (!empty($headers)) {
                    $item = [];
                    foreach ($headers as $idx => $h) {
                        $item[$h] = $rowData[$idx] ?? '';
                    }
                    $rows[] = $item;
                } else {
                    $rows[] = $rowData;
                }
            }
        } catch (\Exception $e) { }
        return $rows;
    }
    public function autoAllocateHoldDOs($productId)
    {
        // Find ALL active DOs for this product that might need stock
        // (including legacy DELIVERING DOs that aren't reserved yet)
        $activeDOs = DB::table('delivery_orders')
            ->join('sales_orders', 'delivery_orders.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.product_id', $productId)
            ->where('sales_orders.status', '!=', 'CANCELLED')
            ->whereIn('delivery_orders.status', ['HOLD', 'WAITING_APPROVAL', 'DRAFT', 'DELIVERING'])
            ->select('delivery_orders.*')
            ->orderBy('delivery_orders.created_at', 'asc') // FIFO
            ->get();

        foreach ($activeDOs as $do) {
            // Count how many items are ALREADY reserved for this DO
            $alreadyReserved = DB::table('inventory_items')
                ->where('reserved_for_do_id', $do->id)
                ->count();

            // How many more do we need to reach qty_ready (for active) or qty_hold (for BO)?
            $targetQty = ($do->status === 'HOLD')
                ? max(0, $do->qty_hold - $alreadyReserved)
                : ($do->qty_ready - $alreadyReserved);

            if ($targetQty <= 0) continue;

            $availableItems = \App\Models\InventoryItem::where('product_id', $productId)
                ->where('status', 'AVAILABLE')
                ->orderBy('id', 'asc')
                ->get();

            $availableStock = $availableItems->count();
            if ($availableStock <= 0) break;

            $canFulfill = min($availableStock, $targetQty);

            if ($canFulfill > 0) {
                if ($do->status === 'HOLD') {
                    $baseDoNumber = preg_replace('/-BO.*$/i', '', $do->do_number);
                    $isPartial = $canFulfill < $targetQty;

                    if ($isPartial) {
                        $existing = DB::table('delivery_orders')
                            ->where('sales_order_id', $do->sales_order_id)
                            ->where('do_number', 'LIKE', $baseDoNumber . '-BO-%')
                            ->pluck('do_number');

                        $maxLetter = '';
                        foreach ($existing as $exNum) {
                            if (preg_match('/-BO-([A-Z])$/i', $exNum, $matches)) {
                                if ($matches[1] > $maxLetter) $maxLetter = $matches[1];
                            }
                        }

                        $nextLetterA = $maxLetter ? chr(ord($maxLetter) + 1) : 'A';
                        $nextLetterB = chr(ord($nextLetterA) + 1);

                        $newDoNumber = $baseDoNumber . '-BO-' . $nextLetterA;
                        $remainingDoNumber = $baseDoNumber . '-BO-' . $nextLetterB;

                        $newDoId = DB::table('delivery_orders')->insertGetId([
                            'do_number' => $newDoNumber,
                            'sales_order_id' => $do->sales_order_id,
                            'customer_id' => $do->customer_id,
                            'qty_ready' => $canFulfill,
                            'qty_hold' => 0,
                            'status' => 'WAITING_APPROVAL',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // Rename DO lama ke BO-B DAN kurangi qty_hold sekaligus (atomic, hindari stale $do)
                        $remainingHold = $do->qty_hold - $canFulfill;
                        DB::table('delivery_orders')->where('id', $do->id)->update([
                            'do_number'  => $remainingDoNumber,
                            'qty_hold'   => $remainingHold,
                            'updated_at' => now(),
                        ]);

                        // Reserve inventory ke DO baru (BO-A)
                        $itemIds = DB::table('inventory_items')
                            ->where('product_id', $productId)
                            ->where('status', 'AVAILABLE')
                            ->orderBy('id', 'asc')
                            ->limit($canFulfill)
                            ->pluck('id');

                        DB::table('inventory_items')->whereIn('id', $itemIds)->update([
                            'status'             => 'RESERVED',
                            'reserved_for_do_id' => $newDoId,
                            'updated_at'         => now(),
                        ]);

                        // Hapus DO lama (BO-B) jika sisa qty_hold sudah 0
                        if ($remainingHold <= 0) {
                            DB::table('delivery_orders')->where('id', $do->id)->delete();
                        }
                    } else {
                        // Full fulfillment — update existing DO langsung jadi WAITING_APPROVAL
                        DB::table('delivery_orders')->where('id', $do->id)->update([
                            'qty_ready'  => $canFulfill,
                            'qty_hold'   => 0,
                            'status'     => 'WAITING_APPROVAL',
                            'updated_at' => now(),
                        ]);
                        $newDoId = $do->id;

                        // Reserve inventory ke DO yang sudah ada
                        $itemIds = DB::table('inventory_items')
                            ->where('product_id', $productId)
                            ->where('status', 'AVAILABLE')
                            ->orderBy('id', 'asc')
                            ->limit($canFulfill)
                            ->pluck('id');

                        DB::table('inventory_items')->whereIn('id', $itemIds)->update([
                            'status'             => 'RESERVED',
                            'reserved_for_do_id' => $newDoId,
                            'updated_at'         => now(),
                        ]);
                    }
                } else {
                    // Logic for existing active DO (DRAFT/DELIVERING) missing reservation
                    $itemIds = DB::table('inventory_items')
                        ->where('product_id', $productId)
                        ->where('status', 'AVAILABLE')
                        ->orderBy('id', 'asc')
                        ->limit($canFulfill)
                        ->pluck('id');

                    DB::table('inventory_items')->whereIn('id', $itemIds)->update([
                        'status' => 'RESERVED',
                        'reserved_for_do_id' => $do->id,
                        'updated_at' => now()
                    ]);

                    \App\Models\AuditLog::record('updated', 'Delivery Orders',
                        "Data Fix: Mengunci stok untuk DO {$do->do_number} (Legacy/Active)", [], ['reserved_qty' => $canFulfill], $do->id);
                }

                \App\Http\Controllers\Api\SalesOrderController::syncStatus($do->sales_order_id);
            }
        }
    }
}
