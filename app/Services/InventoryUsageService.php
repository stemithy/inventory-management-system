<?php

namespace App\Services;

use App\Models\Product;
use App\Models\InventoryUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class InventoryUsageService
{
    public function createUsage(array $data, int $userId): InventoryUsage
    {
        $data = Validator::make($data, [
            'usage_date' => ['required', 'date_format:Y-m-d'],
            'submission_token' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
            ],
            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
            ],
        ])->validate();

        try {
            return DB::transaction(function () use ($data, $userId) {

                // Create the usage record.
                // The unique submission token prevents duplicate processing.
                $usage = InventoryUsage::create([
                    'usage_date' => $data['usage_date'],
                    'created_by' => $userId,
                    'submission_token' => $data['submission_token'],
                    'notes' => $data['notes'] ?? null,
                ]);

                // Retrieve and lock the selected products.
                $productIds = collect($data['items'])
                    ->pluck('product_id')
                    ->sort()
                    ->values();

                $products = Product::whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                // Verify that every product has sufficient inventory.
                foreach ($data['items'] as $index => $item) {
                    $product = $products->get($item['product_id']);

                    if (!$product) {
                        throw ValidationException::withMessages([
                            "items.{$index}.product_id" =>
                                'The selected product could not be found.',
                        ]);
                    }

                    if ($product->quantity < $item['quantity']) {
                        throw ValidationException::withMessages([
                            "items.{$index}.quantity" =>
                                "Insufficient inventory for {$product->name}. "
                                . "Available: {$product->quantity}. "
                                . "Requested: {$item['quantity']}.",
                        ]);
                    }
                }

                // Deduct inventory and record each usage item.
                foreach ($data['items'] as $index => $item) {
                    $product = $products->get($item['product_id']);
                    $quantity = (int) $item['quantity'];

                    $updated = Product::whereKey($product->id)
                        ->where('quantity', '>=', $quantity)
                        ->decrement('quantity', $quantity);

                    if ($updated !== 1) {
                        throw ValidationException::withMessages([
                            "items.{$index}.quantity" =>
                                "Unable to deduct inventory for {$product->name}. "
                                . 'Please check the available stock.',
                        ]);
                    }

                    $usage->items()->create([
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                    ]);
                }

                return $usage;
            });

        } catch (UniqueConstraintViolationException $e) {

            $alreadySubmitted = InventoryUsage::where(
                'submission_token',
                $data['submission_token']
            )->exists();

            if ($alreadySubmitted) {
                throw ValidationException::withMessages([
                    'submission_token' =>
                        'This usage record has already been submitted.',
                ]);
            }

            throw $e;
        }
    }
}
