<?php

namespace App\Providers;

use App\Models\Claim;
use App\Models\CustomerProfile;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\ReturnOrder;
use App\Models\SalesOrder;
use App\Models\ScrapSettlement;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\User;
use App\Observers\AuditObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     * Daftarkan AuditObserver ke semua model yang ingin di-audit.
     */
    public function boot(): void
    {
        User::observe(AuditObserver::class);
        Product::observe(AuditObserver::class);
        StockIn::observe(AuditObserver::class);
        StockOut::observe(AuditObserver::class);
        SalesOrder::observe(AuditObserver::class);
        Claim::observe(AuditObserver::class);
        PurchaseOrder::observe(AuditObserver::class);
        InventoryItem::observe(AuditObserver::class);
        ScrapSettlement::observe(AuditObserver::class);
        CustomerProfile::observe(AuditObserver::class);
        ReturnOrder::observe(AuditObserver::class);
    }
}
