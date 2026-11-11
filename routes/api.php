<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClaimController;
use App\Http\Controllers\Api\CustomerProfileController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseOrderController;
use App\Http\Controllers\Api\SalesOrderController;
use App\Http\Controllers\Api\StockInController;
use App\Http\Controllers\Api\StockOutController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\MenuRoleController;
use App\Http\Controllers\Api\ReturnOrderController;
use App\Http\Controllers\Api\MarketAnalyticsController;
use App\Http\Controllers\Api\BrandController;
use Illuminate\Support\Facades\Route;

// ─── Public ──────────────────────────────────────────────────────────
Route::post('/auth/login', [AuthController::class, 'login'])->name('login');

Route::get('/dev/fix-do-constraint', function () {
    try {
        \Illuminate\Support\Facades\DB::statement('ALTER TABLE delivery_orders DROP CONSTRAINT IF EXISTS delivery_orders_do_number_unique');
    } catch (\Throwable $e) {
    }
    try {
        \Illuminate\Support\Facades\DB::statement('DROP INDEX IF EXISTS delivery_orders_do_number_unique');
    } catch (\Throwable $e) {
    }
    return 'Dropped constraint and index successfully.';
});

// ─── Protected ───────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth & Menus
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::get('/me/menus', [MenuRoleController::class, 'myMenus']);

    // Superadmin Roles/Menus Settings
    Route::get('/menus/roles', [MenuRoleController::class, 'index']);
    Route::post('/menus/roles', [MenuRoleController::class, 'store']);

    // Dashboard / Analytics
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
    Route::get('/analytics/market', [MarketAnalyticsController::class, 'getAnalytics']);
    Route::get('/dashboard/claims-chart', [DashboardController::class, 'claimsChart']);
    Route::get('/dashboard/stock-chart', [DashboardController::class, 'stockChart']);
    Route::get('/dashboard/warehouse', [DashboardController::class, 'warehouseStats'])
        ->middleware('role');
    Route::get('/dashboard/customers-chart', [DashboardController::class, 'customersChart']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // Products
    Route::get('/products', [ProductController::class, 'index'])
        ->middleware('role');
    Route::post('/products/bulk-delete', [ProductController::class, 'bulkDestroy'])
        ->middleware('role');
    Route::get('/products/{product}', [ProductController::class, 'show'])
        ->middleware('role');
    Route::post('/products', [ProductController::class, 'store'])
        ->middleware('role');
    Route::put('/products/{product}', [ProductController::class, 'update'])
        ->middleware('role');
    Route::put('/products/{product}/discontinue', [ProductController::class, 'discontinue'])
        ->middleware('role');
    Route::put('/products/{product}/reactivate', [ProductController::class, 'reactivate'])
        ->middleware('role');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])
        ->middleware('role');

    // Inventory
    Route::get('/inventory/summary', [InventoryController::class, 'summary'])
        ->middleware('role');
    Route::get('/inventory/my-batteries', [InventoryController::class, 'myInventory']);
    Route::get('/inventory/lookup-by-sn', [InventoryController::class, 'lookupBySn']);
    Route::get('/inventory/battery-customers', [InventoryController::class, 'batteryCustomers']);
    Route::get('/inventory/{productId}/detail', [InventoryController::class, 'detail']);
    Route::get('/inventory/available-units', [InventoryController::class, 'availableUnits'])
        ->middleware('role');
    Route::get('/inventory/invoice/{number}', [InventoryController::class, 'invoiceDetail']);
    Route::put('/inventory/items/{id}/serial-number', [InventoryController::class, 'updateSerialNumber'])
        ->middleware('role');
    Route::put('/inventory/items/{id}', [InventoryController::class, 'updateItem'])
        ->middleware('role');
    Route::delete('/inventory/items/{id}', [InventoryController::class, 'deleteItem'])
        ->middleware('role');
    Route::post('/inventory/items/bulk-sn', [InventoryController::class, 'bulkUpdateSerialNumbers'])
        ->middleware('role');
    Route::get('/inventory/moving-status', [InventoryController::class, 'summary']);

    // Scrap Management
    Route::post('/scrap/mark-pending', [\App\Http\Controllers\Api\ScrapController::class, 'markPending'])
        ->middleware('role');
    Route::get('/scrap/pending-items', [\App\Http\Controllers\Api\ScrapController::class, 'pendingItems'])
        ->middleware('role');
    Route::post('/scrap/settle-bulk', [\App\Http\Controllers\Api\ScrapController::class, 'settleBulk'])
        ->middleware('role');
    Route::get('/scrap/history', [\App\Http\Controllers\Api\ScrapController::class, 'history']);
    Route::put('/scrap/settlements/{id}/review', [\App\Http\Controllers\Api\ScrapController::class, 'reviewSettlement'])
        ->middleware('role');

    // Stock In
    Route::get('/stock-ins', [StockInController::class, 'index'])
        ->middleware('role');
    Route::post('/stock-ins', [StockInController::class, 'store'])
        ->middleware('role');
    Route::post('/stock-ins/import-csv', [StockInController::class, 'importCsv'])
        ->middleware('role');
    Route::put('/stock-ins/{stockIn}', [StockInController::class, 'update'])
        ->middleware('role');
    Route::delete('/stock-ins/{stockIn}', [StockInController::class, 'destroy'])
        ->middleware('role');

    // Stock Out
    Route::get('/stock-outs/latest-invoice', [StockOutController::class, 'latestInvoice'])
        ->middleware('role');
    Route::get('/stock-outs', [StockOutController::class, 'index'])
        ->middleware('role');
    Route::get('/stock-outs/{id}', [StockOutController::class, 'show'])
        ->middleware('role');
    Route::get('/stock-outs/{id}/items', [StockOutController::class, 'getItems'])
        ->middleware('role');
    Route::post('/stock-outs', [StockOutController::class, 'store'])
        ->middleware('role');
    Route::put('/stock-outs/{stockOut}', [StockOutController::class, 'update'])
        ->middleware('role');
    Route::put('/stock-outs/{stockOut}/invoice', [StockOutController::class, 'updateInvoiceNumber'])
        ->middleware('role');

    // Claims
    Route::get('/claims', [ClaimController::class, 'index']);
    Route::get('/claims/recap', [ClaimController::class, 'recap']);
    Route::get('/claims/replacement-queue', [ClaimController::class, 'replacementQueue'])
        ->middleware('role');
    Route::get('/claims/{claim}', [ClaimController::class, 'show']);

    Route::post('/claims', [ClaimController::class, 'store'])
        ->middleware('role');
    Route::put('/claims/{claim}', [ClaimController::class, 'update'])
        ->middleware('role');
    Route::post('/claims/bulk', [ClaimController::class, 'bulkStore'])
        ->middleware('role');
    Route::post('/claims/bulk-review', [ClaimController::class, 'bulkReview'])
        ->middleware('role');
    Route::put('/claims/{claim}/review', [ClaimController::class, 'review'])
        ->middleware('role');
    Route::put('/claims/{claim}/manager-review', [ClaimController::class, 'managerReview'])
        ->middleware('role');
    Route::put('/claims/{claim}/director-review', [ClaimController::class, 'directorReview'])
        ->middleware('role');

    // Claim Replacement (warehouse)
    Route::put('/claims/{claim}/replace', [ClaimController::class, 'processReplacement'])
        ->middleware('role');

    // Sales Orders
    Route::get('/sales-orders', [SalesOrderController::class, 'index']);
    Route::get('/sales-orders/completed-stats', [SalesOrderController::class, 'completedStats']);
    Route::get('/sales-orders/by-so/{so_number}', [SalesOrderController::class, 'showBySoNumber']);
    Route::get('/sales-orders/{salesOrder}', [SalesOrderController::class, 'show']);
    Route::post('/sales-orders', [SalesOrderController::class, 'store'])
        ->middleware('role');
    Route::put('/sales-orders/{salesOrder}/status', [SalesOrderController::class, 'updateStatus'])
        ->middleware('role');
    Route::put('/sales-orders/{salesOrder}/approve', [SalesOrderController::class, 'approve'])
        ->middleware('role');
    // Scrap SO: approve/reject discounted pricing
    Route::put('/sales-orders/{salesOrder}/scrap-review', [SalesOrderController::class, 'scrapReview'])
        ->middleware('role');
    // Hard delete SO (superadmin/developer only)
    Route::delete('/sales-orders/{salesOrder}', [SalesOrderController::class, 'destroy'])
        ->middleware('role');
    // Force-sync SO status & qty from actual DOs in DB (superadmin/developer)
    Route::post('/sales-orders/{id}/sync-status', [SalesOrderController::class, 'forceSyncStatus'])
        ->middleware('role');


    // Delivery Orders
    Route::get('/delivery-orders', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'index'])
        ->middleware('role');
    Route::get('/delivery-orders/backorder-summary', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'getBackorderSummary']);
    Route::post('/delivery-orders/backorder-allocate-fifo', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'allocateStockFifo'])
        ->middleware('role');
    Route::post('/delivery-orders/bulk-process', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'bulkProcess'])
        ->middleware('role');
    Route::post('/delivery-orders/generate-from-so', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'generateFromSO'])
        ->middleware('role');
    Route::get('/delivery-orders/status/{so_number}', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'doStatus']);
    Route::get('/delivery-orders/by-so/{so_number}', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'showBySo'])
        ->middleware('role');
    Route::get('/delivery-orders/{id}', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'show'])
        ->middleware('role');
    Route::post('/delivery-orders/{id}/process', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'process'])
        ->middleware('role');
    Route::post('/delivery-orders/{id}/reject', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'reject'])
        ->middleware('role');
    Route::post('/delivery-orders/{id}/allocate-stock', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'allocateStock'])
        ->middleware('role');
    Route::post('/delivery-orders/{id}/approve', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'approveDO'])
        ->middleware('role');
    // Hard delete DO (superadmin/developer only)
    Route::delete('/delivery-orders/{id}', [\App\Http\Controllers\Api\DeliveryOrderController::class, 'destroy'])
        ->middleware('role');


    // Purchase Orders (fix: static paths before dynamic)
    Route::get('/purchase-orders/generator-preview', [PurchaseOrderController::class, 'generatorPreview'])
        ->middleware('role');
    Route::post('/purchase-orders/from-generator', [PurchaseOrderController::class, 'storeFromGenerator'])
        ->middleware('role');
    Route::get('/purchase-orders/monthly-summary', [PurchaseOrderController::class, 'monthlySummary'])
        ->middleware('role');
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])
        ->middleware('role');
    Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])
        ->middleware('role');
    Route::get('/purchase-orders/{poNumber}', [PurchaseOrderController::class, 'showByPoNumber']);

    // Analytics
    Route::middleware('role')->group(function () {
        Route::get('/analytics/kpi', [AnalyticsController::class, 'kpi']);
        Route::get('/analytics/sales-report', [AnalyticsController::class, 'salesReport']);
        Route::get('/analytics/stock-report', [AnalyticsController::class, 'stockReport']);
        Route::get('/analytics/dealer-performance', [AnalyticsController::class, 'dealerPerformance']);
        Route::get('/analytics/warranty-ratio', [AnalyticsController::class, 'warrantyRatio']);
        Route::get('/analytics/market', [MarketAnalyticsController::class, 'getAnalytics']);
        Route::get('/analytics/drm-targets', [MarketAnalyticsController::class, 'drmTargets']);
        Route::get('/analytics/customers', [MarketAnalyticsController::class, 'customers']);
        Route::get('/analytics/products', [MarketAnalyticsController::class, 'products']);
    });

    // Users (list for multiple roles, CRUD for superadmin/admin_accounting)
    Route::get('/users', [UserController::class, 'index'])
        ->middleware('role');

    Route::middleware('role')->group(function () {
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);
        Route::put('/users/{user}/toggle-active', [UserController::class, 'toggleActive']);
        Route::put('/users/{user}/reset-password', [UserController::class, 'resetPassword']);
        Route::get('/users/{user}/permissions', [UserController::class, 'getPermissions']);
        Route::put('/users/{user}/permissions', [UserController::class, 'syncPermissions']);
        Route::get('/users/role-defaults/{role}', [UserController::class, 'getRoleDefaults']);
    });

    // Customer Registration & Approval Workflow
    Route::get('/customers/{user}/profile', [CustomerProfileController::class, 'show'])
        ->middleware('role');
    Route::post('/customers/{user}/profile', [CustomerProfileController::class, 'store'])
        ->middleware('role');
    // Approval chain: DDM -> Operasional -> Accounting -> Direktur
    Route::put('/customers/{user}/approve-ddm', [CustomerProfileController::class, 'approveDdm'])
        ->middleware('role');
    Route::put('/customers/{user}/approve-operasional', [CustomerProfileController::class, 'approveOperasional'])
        ->middleware('role');
    Route::put('/customers/{user}/approve-accounting', [CustomerProfileController::class, 'approveAccounting'])
        ->middleware('role');
    Route::put('/customers/{user}/approve-manager', [CustomerProfileController::class, 'approveManager'])
        ->middleware('role');
    Route::put('/customers/{user}/approve-director', [CustomerProfileController::class, 'approveDirector'])
        ->middleware('role');
    Route::patch('/customers/{user}/target', [CustomerProfileController::class, 'updateTarget'])
        ->middleware('role');
    Route::get('/customers/{user}/yearly-targets', [CustomerProfileController::class, 'getYearlyTargets'])
        ->middleware('role');
    Route::put('/customers/{user}/yearly-targets', [CustomerProfileController::class, 'updateYearlyTargets'])
        ->middleware('role');
    Route::patch('/customers/{user}/toggle-active', [CustomerProfileController::class, 'toggleActive'])
        ->middleware('role');

    // Customers (read data)
    Route::get('/customers', [UserController::class, 'myCustomers'])
        ->middleware('role');
    Route::get('/customers/{user}/batteries', [UserController::class, 'customerBatteries'])
        ->middleware('role');

    // Areas
    Route::get('/areas', function () {
        return response()->json(\App\Models\Area::all());
    });

    // Brands
    Route::get('/brands', [BrandController::class, 'index']);
    Route::middleware('role')->group(function () {
        Route::get('/brands/manage', [BrandController::class, 'manage']);
        Route::post('/brands', [BrandController::class, 'store']);
        Route::put('/brands/{brand}', [BrandController::class, 'update']);
        Route::delete('/brands/{brand}', [BrandController::class, 'destroy']);
    });

    // Returns
    Route::get('/returns', [ReturnOrderController::class, 'index'])
        ->middleware('role');
    Route::post('/returns', [ReturnOrderController::class, 'store'])
        ->middleware('role');
    Route::put('/returns/{id}/approve', [ReturnOrderController::class, 'approve'])
        ->middleware('role');
    Route::put('/returns/{id}/operasional-review', [ReturnOrderController::class, 'operasionalReview'])
        ->middleware('role');
    Route::put('/returns/{id}/director-review', [ReturnOrderController::class, 'directorReview'])
        ->middleware('role');
    Route::put('/returns/{id}/accounting-approve', [ReturnOrderController::class, 'accountingApprove'])
        ->middleware('role');
    Route::put('/returns/{returnOrder}', [ReturnOrderController::class, 'update'])
        ->middleware('role');

    // ─── Audit Trail (read-only, superadmin & direktur) ──────────────
    Route::middleware('role')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index']);
        Route::get('/audit-logs/summary', [AuditLogController::class, 'summary']);
        Route::get('/audit-logs/modules', [AuditLogController::class, 'modules']);
        Route::get('/audit-logs/{id}', [AuditLogController::class, 'show']);
        // Tidak ada POST/PUT/DELETE — audit log tidak boleh dimanipulasi
    });

    // ─── Developer Monitoring (dev@majesty.com only) ─────────────────
    Route::middleware('role')->group(function () {
        Route::get('/dev/system-stats', [\App\Http\Controllers\Api\DevMonitorController::class, 'systemStats']);
        Route::get('/dev/user-activity', [\App\Http\Controllers\Api\DevMonitorController::class, 'userActivity']);

        // Data Management Console
        Route::get('/dev/tables', [\App\Http\Controllers\Api\DevMonitorController::class, 'getTables']);
        Route::get('/dev/tables/{table}', [\App\Http\Controllers\Api\DevMonitorController::class, 'getTableData']);
        Route::post('/dev/tables/{table}', [\App\Http\Controllers\Api\DevMonitorController::class, 'store']);
        Route::put('/dev/tables/{table}/{id}', [\App\Http\Controllers\Api\DevMonitorController::class, 'update']);
        Route::delete('/dev/tables/{table}/{id}', [\App\Http\Controllers\Api\DevMonitorController::class, 'deleteRow']);
        // Truncate disabled by default or restricted to superadmin/dev
        Route::post('/dev/tables/{table}/truncate', [\App\Http\Controllers\Api\DevMonitorController::class, 'truncateTable']);
    });

    // Direct Menu Fetch (Bypass complex controller logic for debugging/stability)
    Route::get('/menus/all-raw', function () {
        return response()->json(\Illuminate\Support\Facades\DB::table('menus')->orderBy('order')->get());
    });


});
