<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnOrder extends Model
{
    protected $fillable = [
        'return_number',
        'distributor_id',
        'product_id',
        'qty',
        'reason',
        'status',
        'director_id',
        'reviewed_at',
        'operasional_reviewed_by',
        'operasional_reviewed_at',
        'stock_in_id',
        'serial_numbers',
    ];

    protected $casts = [
        'reviewed_at'             => 'datetime',
        'operasional_reviewed_at' => 'datetime',
    ];

    public function distributor()
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function director()
    {
        return $this->belongsTo(User::class, 'director_id');
    }

    public function operasionalReviewer()
    {
        return $this->belongsTo(User::class, 'operasional_reviewed_by');
    }

    public function stockIn()
    {
        return $this->belongsTo(StockIn::class);
    }
}
