<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\HasLocalDates;

class Claim extends Model
{
    use HasLocalDates;
    protected $fillable = [
        'claim_number',
        'inventory_item_id',
        'product_id',
        'claimant_id',
        'status',
        'reason',
        'damage_date',
        'delivery_date',
        'photo_path',
        'decline_reason',
        'admin_notes',
        'director_notes',
        'manager_notes',
        'reviewed_by',
        'reviewed_at',
        'director_reviewed_by',
        'director_reviewed_at',
        'manager_reviewed_by',
        'replacement_item_id',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'director_reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
            'damage_date' => 'date',
            'delivery_date' => 'date',
        ];
    }

    // ─── Relationships ───────────────────────────────────────────────

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function claimant()
    {
        return $this->belongsTo(User::class, 'claimant_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function directorReviewer()
    {
        return $this->belongsTo(User::class, 'director_reviewed_by');
    }

    public function managerReviewer()
    {
        return $this->belongsTo(User::class, 'manager_reviewed_by');
    }

    public function replacementItem()
    {
        return $this->belongsTo(InventoryItem::class, 'replacement_item_id');
    }

    /**
     * Retrieve the model for a bound value.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        if (is_string($value) && str_starts_with($value, 'CLM-')) {
            return $this->where('claim_number', 'LIKE', $value . '%')->first();
        }

        return parent::resolveRouteBinding($value, $field);
    }

    // ─── Helpers ─────────────────────────────────────────────────────

    public static function generateClaimNumber(): string
    {
        $prefix = 'CLM';
        $date = now()->format('Ymd');
        
        $lastClaim = self::whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = 1;
        if ($lastClaim) {
            $parts = explode('-', $lastClaim->claim_number);
            if (count($parts) >= 3) {
                $nextNumber = intval($parts[2]) + 1;
            }
        }

        return $prefix . '-' . $date . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
