<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\HasLocalDates;

class SalesOrder extends Model
{
    use HasLocalDates;
    protected $fillable = [
        'so_number',
        'customer_id',
        'product_id',
        'qty',
        'requester_id',
        'approved_by',
        'status',
        'notes',
        'type',
        'is_scrap',
        'override_scrap_price',
        'fulfilled_qty',
        'hold_qty',
        'scrap_approved',
        'scrap_approved_by',
        'scrap_approved_at',
        'scrap_reject_reason',
        'unit_price',
        'total_price',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public static function generateSONumber($soDate = null): string
    {
        $prefix = 'SO';
        $carbonDate = $soDate ? \Carbon\Carbon::parse($soDate) : now();
        $dateStr = $carbonDate->format('Ymd');
        $count = self::whereYear('created_at', $carbonDate->year)
            ->whereMonth('created_at', $carbonDate->month)
            ->distinct()
            ->count('so_number') + 1;
        return $prefix . '-' . $dateStr . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}
