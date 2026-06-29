<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\HasLocalDates;

class StockIn extends Model
{
    use HasLocalDates;
    protected $fillable = [
        'product_id',
        'qty',
        'source',
        'received_date',
        'document_path',
        'created_by',
        'po_number',
        'photo',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'received_date' => 'date',
            'qty' => 'integer',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function inventoryItems()
    {
        return $this->hasMany(InventoryItem::class);
    }
}
