<?php

namespace App\Models;

use App\Enums\PurchaseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PurchaseItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_id',
        'product_id',
        'quantity',
        'unit_price',
        'subtotal',
        'selling_price',
    ];

    protected $casts = [
        'purchase_id' => 'integer',
        'product_id' => 'integer',
        'quantity' => 'integer',
        'unit_price' => 'float',
        'subtotal' => 'float',
        'selling_price' => 'float',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function receiptItems(): HasMany
    {
        return $this->hasMany(PurchaseReceiptItem::class);
    }

    public function getReceivedQuantityAttribute(): ?int
    {
        if ($this->relationLoaded('receiptItems')) {
            $received = (int) $this->receiptItems
                ->sum('quantity_received');
        } else {
            $received = (int) $this->receiptItems()
                ->sum('quantity_received');
        }

        if ($received > 0) {
            return $received;
        }

        // Historical purchases completed before receipt tracking.
        if ($this->purchase->status === PurchaseStatus::RECEIVED) {
            return $this->quantity;
        }

        // Historical paid purchases may not have been received.
        if ($this->purchase->status === PurchaseStatus::PAID) {
            return null;
        }

        return 0;
    }

    public function getOutstandingQuantityAttribute(): ?int
    {
        $received = $this->received_quantity;

        if ($received === null) {
            return null;
        }

        if ($this->purchase->status === PurchaseStatus::CANCELLED) {
            return 0;
        }

        return max(0, $this->quantity - $received);
    }

    public function getIsFullyReceivedAttribute(): bool
    {
        return $this->received_quantity !== null
            && $this->received_quantity === $this->quantity;
    }
}
