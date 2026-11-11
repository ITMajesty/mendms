<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_DISCONTINUED = 'DISCONTINUED';

    protected $fillable = [
        'name',
        'sn_code',
        'category',
        'brand',
        'status',
        'discontinued_at',
        'discontinued_by',
        'discontinued_reason',
        'warranty_months',
        'min_stock',
        'target_monthly',
        'description',
        'het',
    ];

    protected function casts(): array
    {
        return [
            'warranty_months' => 'integer',
            'min_stock' => 'integer',
            'target_monthly' => 'integer',
            'het' => 'float',
            'discontinued_at' => 'datetime',
        ];
    }

    // ─── Status Helpers ──────────────────────────────────────────────

    public function isDiscontinued(): bool
    {
        return $this->status === self::STATUS_DISCONTINUED;
    }

    // ─── Relationships ───────────────────────────────────────────────

    public function inventoryItems()
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function stockIns()
    {
        return $this->hasMany(StockIn::class);
    }

    public function stockOuts()
    {
        return $this->hasMany(StockOut::class);
    }

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }

    public function discontinuedBy()
    {
        return $this->belongsTo(User::class, 'discontinued_by');
    }

    // ─── Stock Helpers ───────────────────────────────────────────────

    public function availableStock(): int
    {
        return $this->inventoryItems()->where('status', 'AVAILABLE')->count();
    }

    public function soldStock(): int
    {
        return $this->inventoryItems()->where('status', 'SOLD')->count();
    }

    public function totalStock(): int
    {
        return $this->inventoryItems()->count();
    }

    public function stockIn(): int
    {
        return $this->stockIns()->sum('qty');
    }

    public function stockOut(): int
    {
        return $this->stockOuts()->sum('qty');
    }

    public function isLowStock(): bool
    {
        return $this->availableStock() < $this->min_stock;
    }

    /**
     * Get next invoice number for this product.
     */
    public function getNextInvoiceNumber(): int
    {
        $lastItem = $this->inventoryItems()->orderByDesc('id')->first();
        if (!$lastItem) {
            return 1;
        }
        // Extract the number from the invoice e.g. INV-ENERBION-0042 → 42
        $parts = explode('-', $lastItem->invoice_number);
        $lastNum = (int) end($parts);
        return $lastNum + 1;
    }

    /**
     * Generate invoice prefix for this product.
     */
    public function getInvoicePrefix(): string
    {
        $cleanName = strtoupper(str_replace([' ', '-'], '', $this->name));
        return 'INV-' . $cleanName;
    }
}
