<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScrapSettlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'photo_batteries',
        'photo_transfer',
        'notes',
        'reject_reason',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function inventoryItems()
    {
        return $this->hasMany(InventoryItem::class, 'scrap_settlement_id');
    }
}
