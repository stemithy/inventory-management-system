<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryUsageItem extends Model
{
    protected $fillable = [
        'inventory_usage_id',
        'product_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function usage(): BelongsTo
    {
        return $this->belongsTo(
            InventoryUsage::class,
            'inventory_usage_id'
        );
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
