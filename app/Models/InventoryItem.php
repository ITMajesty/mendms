<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = [
        'product_id',
        'invoice_number',
        'serial_number',
        'status',
        'buyer_id',
        'sold_at',
        'warranty_start_date',
        'warranty_end_date',
        'replacement_for_item_id',
        'stock_in_id',
        'stock_out_id',
        'scrap_settlement_id',
        'reserved_for_do_id',
        'is_returned',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'sold_at' => 'datetime',
            'warranty_start_date' => 'date',
            'warranty_end_date' => 'date',
        ];
    }

    protected static function booted()
    {
        static::updated(function ($item) {
            if ($item->isDirty('serial_number')) {
                $claim = \App\Models\Claim::where('replacement_item_id', $item->id)
                    ->orWhere('inventory_item_id', $item->id)
                    ->first();
                if ($claim) {
                    $replacementItem = \App\Models\InventoryItem::find($claim->replacement_item_id);
                    $productIds = array_values(array_unique(array_filter([
                        $claim->product_id,
                        $replacementItem?->product_id,
                    ])));
                    $stockOut = \App\Models\StockOut::whereIn('product_id', $productIds)
                        ->where('type', 'CLAIM')
                        ->where('notes', 'LIKE', 'CLAIM: ' . $claim->claim_number . ' | %')
                        ->first();
                    if ($stockOut) {
                        $oldItem = $claim->inventoryItem;
                        $newItem = $claim->replacementItem;
                        $oldSn = $oldItem ? $oldItem->serial_number : '-';
                        $newSn = $newItem ? $newItem->serial_number : '-';
                        $stockOut->notes = "CLAIM: {$claim->claim_number} | Penggantian SN {$oldSn} → SN {$newSn}";
                        $stockOut->save();
                    }
                }
            }
        });
    }

    // ─── Relationships ───────────────────────────────────────────────

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function stockIn()
    {
        return $this->belongsTo(StockIn::class);
    }

    public function stockOut()
    {
        return $this->belongsTo(StockOut::class);
    }

    public function scrapSettlement()
    {
        return $this->belongsTo(ScrapSettlement::class, 'scrap_settlement_id');
    }

    public function claims()
    {
        return $this->hasMany(Claim::class, 'inventory_item_id');
    }

    /**
     * The original item that this battery replaced (warranty chain).
     */
    public function replacementFor()
    {
        return $this->belongsTo(InventoryItem::class, 'replacement_for_item_id');
    }

    /**
     * The item that replaced this battery.
     */
    public function replacedBy()
    {
        return $this->hasOne(InventoryItem::class, 'replacement_for_item_id');
    }

    // ─── Warranty Helpers ────────────────────────────────────────────

    public function isWarrantyActive(): bool
    {
        if (!$this->warranty_end_date) {
            return false;
        }
        return Carbon::now()->lt($this->warranty_end_date);
    }

    public function getRemainingWarrantyAttribute(): ?string
    {
        if (!$this->warranty_end_date) {
            return null;
        }

        $now = Carbon::now();
        $end = Carbon::parse($this->warranty_end_date);

        if ($now->gte($end)) {
            return 'Expired';
        }

        $months = (int) floor($now->floatDiffInMonths($end));
        $tempDate = $now->copy()->addMonths($months);
        $days = (int) $tempDate->diffInDays($end);

        if ($months > 0) {
            return $months . ' bulan' . ($days > 0 ? ' ' . $days . ' hari' : '');
        }
        return $days . ' hari';
    }

    public function isClaimable(): bool
    {
        return $this->status === 'SOLD' && $this->isWarrantyActive();
    }

    public function hasActiveClaim(): bool
    {
        return $this->claims()
            ->whereNotIn('status', ['DECLINED', 'COMPLETED'])
            ->exists();
    }
}
