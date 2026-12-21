<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryUsage extends Model
{
    protected $fillable = [
        'usage_date',
        'created_by',
        'submission_token',
        'notes',
    ];

    protected $casts = [
        'usage_date' => 'date',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(InventoryUsageItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
