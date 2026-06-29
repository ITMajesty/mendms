<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\HasLocalDates;

class StockOut extends Model
{
    use HasLocalDates;
    protected $fillable = [
        'product_id',
        'type',
        'qty',
        'buyer_id',
        'sold_date',
        'proof_path',
        'invoice_prefix',
        'invoice_start_number',
        'invoice_end_number',
        'invoice_number_external',
        'do_number',
        'invoice_proof_path',
        'created_by',
        'notes',
        'photo',
    ];

    protected function casts(): array
    {
        return [
            'sold_date' => 'date',
            'qty' => 'integer',
            'invoice_start_number' => 'integer',
            'invoice_end_number' => 'integer',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function inventoryItems()
    {
        return $this->hasMany(InventoryItem::class);
    }

    /**
     * Get all generated invoice numbers for this stock out.
     */
    public function getInvoiceRangeAttribute(): string
    {
        $start = str_pad($this->invoice_start_number, 4, '0', STR_PAD_LEFT);
        $end = str_pad($this->invoice_end_number, 4, '0', STR_PAD_LEFT);
        return "{$this->invoice_prefix}-{$start} s/d {$this->invoice_prefix}-{$end}";
    }
}
