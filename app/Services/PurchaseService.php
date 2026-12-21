<?php

namespace App\Services;

use Exception;
use App\Models\Product;
use App\Models\Purchase;
use App\DTOs\PurchaseData;
use App\Models\PurchaseItem;
use App\Models\PurchaseReceipt;
use Illuminate\Support\Str;
use App\Enums\PurchaseStatus;
use Illuminate\Support\Facades\DB;
use App\Exceptions\PurchaseException;
use App\Exceptions\SubmissionConflictException;

class PurchaseService
{
    public function __construct(
        protected FinanceTransactionService $financeService
    ) {
    }


    public function createPurchase(
        PurchaseData $data,
        int $userId,
        ?string $submissionToken = null,
        ?string $submissionHash = null
    ): Purchase {
        return DB::transaction(function () use (
            $data,
            $userId,
            $submissionToken,
            $submissionHash
        ) {
            try {
                $purchase = Purchase::create([
                    'invoice_number' => $data->invoice_number,
                    'supplier_id' => $data->supplier_id,
                    'purchase_date' => $data->purchase_date,
                    'due_date' => $data->due_date,
                    'status' => $data->status,
                    'notes' => $data->notes,
                    'proof_image' => $data->proof_image,
                    'created_by' => $userId,
                    'submission_token' => $submissionToken,
                    'submission_hash' => $submissionHash,
                    'total' => 0,
                ]);

                $this->syncItems($purchase, $data->items);

                return $purchase;

            } catch (\Illuminate\Database\QueryException $e) {
                // Preserve database exceptions for duplicate-key handling.
                throw $e;

            } catch (Exception $e) {
                throw PurchaseException::creationFailed(
                    $e->getMessage(),
                    ['supplier_id' => $data->supplier_id]
                );
            }
        });
    }

    public function updatePurchase(Purchase $purchase, PurchaseData $data): Purchase
    {
        return DB::transaction(function () use ($purchase, $data) {
            try {
                $purchase = Purchase::query()
                    ->lockForUpdate()
                    ->findOrFail($purchase->id);
                if (!in_array($purchase->status, [PurchaseStatus::DRAFT, PurchaseStatus::ORDERED])) {
                    throw PurchaseException::invalidStatus('update', $purchase->status->label(), ['id' => $purchase->id]);
                }

                $purchase->update([
                    'invoice_number' => $data->invoice_number,
                    'supplier_id' => $data->supplier_id,
                    'purchase_date' => $data->purchase_date,
                    'due_date' => $data->due_date,
                    'notes' => $data->notes,
                    'proof_image' => $data->proof_image,
                ]);

                // Full sync of items
                $purchase->items()->delete();
                $this->syncItems($purchase, $data->items);

                return $purchase->refresh();

            } catch (Exception $e) {
                if ($e instanceof PurchaseException)
                    throw $e;
                throw PurchaseException::updateFailed($e->getMessage(), ['id' => $purchase->id]);
            }
        });
    }

    public function deletePurchase(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            try {
                $purchase = Purchase::query()
                    ->lockForUpdate()
                    ->findOrFail($purchase->id);
                if (!in_array($purchase->status, [PurchaseStatus::DRAFT, PurchaseStatus::CANCELLED])) {
                    throw PurchaseException::deletionFailed(
                        "Cannot delete purchase with status [{$purchase->status->label()}]. Only Draft or Cancelled purchases can be deleted.",
                        ['id' => $purchase->id, 'status' => $purchase->status->value]
                    );
                }

                $this->financeService->voidTransaction($purchase);

                $purchase->items()->delete();
                $purchase->delete();

            } catch (Exception $e) {
                if ($e instanceof PurchaseException)
                    throw $e;
                throw PurchaseException::deletionFailed($e->getMessage(), ['id' => $purchase->id]);
            }
        });
    }

    public function markAsOrdered(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            $purchase = Purchase::query()
                ->lockForUpdate()
                ->findOrFail($purchase->id);
            if ($purchase->status !== PurchaseStatus::DRAFT) {
                throw PurchaseException::invalidStatus('order', $purchase->status->label(), ['id' => $purchase->id]);
            }

            if ($purchase->items()->count() === 0) {
                throw PurchaseException::updateFailed("Cannot order a purchase with no items.", ['id' => $purchase->id]);
            }

            $purchase->update(['status' => PurchaseStatus::ORDERED]);
        });
    }


    public function markAsReceived(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            $purchase = Purchase::query()
                ->lockForUpdate()
                ->findOrFail($purchase->id);

            if (!in_array($purchase->status, [
                PurchaseStatus::DRAFT,
                PurchaseStatus::ORDERED,
            ])) {
                throw PurchaseException::invalidStatus(
                    'receive',
                    $purchase->status->label(),
                    ['id' => $purchase->id]
                );
            }

            $quantities = $purchase->items()
                ->pluck('quantity', 'id')
                ->toArray();

            $this->receiveDelivery(
                purchase: $purchase,
                quantities: $quantities,
                userId: (int) auth()->id(),
                receivedDate: now()->toDateString(),
                submissionToken: (string) Str::uuid()
            );
        });
    }

    public function receiveDelivery(
        Purchase $purchase,
        array $quantities,
        int $userId,
        string $receivedDate,
        string $submissionToken,
        ?string $packingSlipNumber = null,
        ?string $notes = null,
        array $attachments = []
    ): PurchaseReceipt {
        return DB::transaction(function () use (
            $purchase,
            $quantities,
            $userId,
            $receivedDate,
            $submissionToken,
            $packingSlipNumber,
            $notes,
            $attachments
        ) {
            // Lock and reload the original purchase.
            $purchase = Purchase::query()
                ->lockForUpdate()
                ->findOrFail($purchase->id);

            if ($userId <= 0) {
                throw PurchaseException::updateFailed(
                    'A receiving employee is required.'
                );
            }

            if (!Str::isUuid($submissionToken)) {
                throw PurchaseException::updateFailed(
                    'Invalid receiving submission token.'
                );
            }


            // Protect against duplicate submissions.
            $existingReceipt = PurchaseReceipt::query()
                ->with(['items', 'attachments'])
                ->where('submission_token', $submissionToken)
                ->first();

            if ($existingReceipt) {
                if (
                    $existingReceipt->purchase_id !== $purchase->id
                    || $existingReceipt->received_by !== $userId
                ) {
                    throw new SubmissionConflictException(
                        'Invalid receiving submission. '
                        . 'Review the purchase before recording another delivery.'
                    );
                }

                // Normalize submitted quantities.
                $submittedQuantities = [];

                foreach ($quantities as $itemId => $quantity) {
                    $quantity = filter_var(
                        $quantity,
                        FILTER_VALIDATE_INT
                    );

                    if ($quantity === false || $quantity < 0) {
                        throw PurchaseException::updateFailed(
                            'Invalid receiving quantity.'
                        );
                    }

                    if ($quantity > 0) {
                        $submittedQuantities[$itemId] = $quantity;
                    }
                }

                // Retrieve quantities from the original delivery.
                $recordedQuantities = $existingReceipt->items
                    ->pluck(
                        'quantity_received',
                        'purchase_item_id'
                    )
                    ->map(fn ($quantity) => (int) $quantity)
                    ->toArray();

                ksort($submittedQuantities);
                ksort($recordedQuantities);

                // Reject changes to an already recorded submission.
                if (
                    $submittedQuantities !== $recordedQuantities
                    || $existingReceipt->received_date->toDateString()
                    !== $receivedDate
                    || $existingReceipt->packing_slip_number
                    !== $packingSlipNumber
                    || $existingReceipt->notes !== $notes
                    || !empty($attachments)
                ) {
                    throw new SubmissionConflictException(
                        'This delivery submission has already been recorded. '
                        . 'Review the delivery history before recording '
                        . 'another shipment or uploading additional files.'
                    );
                }

                // Return the original delivery without modifying inventory.
                return $existingReceipt;
            }


            // Only open purchases can receive inventory.
            if (!in_array($purchase->status, [
                PurchaseStatus::DRAFT,
                PurchaseStatus::ORDERED,
                PurchaseStatus::PARTIALLY_RECEIVED,
            ])) {
                throw PurchaseException::invalidStatus(
                    'receive',
                    $purchase->status->label(),
                    ['id' => $purchase->id]
                );
            }

            $items = $purchase->items()
                ->with('receiptItems')
                ->orderBy('product_id')
                ->orderBy('id')
                ->get()
                ->keyBy('id');

            if ($items->isEmpty()) {
                throw PurchaseException::updateFailed(
                    'Cannot receive a purchase with no items.'
                );
            }

            $validatedQuantities = [];

            // Validate every submitted quantity before
            // creating records or modifying stock.
            foreach ($quantities as $itemId => $quantity) {
                if (!$items->has($itemId)) {
                    throw PurchaseException::updateFailed(
                        'A submitted item does not belong to this purchase.'
                    );
                }

                $quantity = filter_var(
                    $quantity,
                    FILTER_VALIDATE_INT
                );

                if ($quantity === false || $quantity < 0) {
                    throw PurchaseException::updateFailed(
                        'Receiving quantities must be non-negative integers.'
                    );
                }

                if ($quantity === 0) {
                    continue;
                }

                $item = $items->get($itemId);

                $alreadyReceived = (int) $item->receiptItems
                    ->sum('quantity_received');

                $outstanding = $item->quantity - $alreadyReceived;

                if ($quantity > $outstanding) {
                    throw PurchaseException::updateFailed(
                        "Item #{$item->id}: receiving quantity exceeds "
                        . "the outstanding quantity of {$outstanding}."
                    );
                }

                $validatedQuantities[$itemId] = $quantity;
            }

            if (empty($validatedQuantities)) {
                throw PurchaseException::updateFailed(
                    'Enter at least one quantity to receive.'
                );
            }

            // Create the delivery record.
            $receipt = $purchase->receipts()->create([
                'received_date' => $receivedDate,
                'received_by' => $userId,
                'packing_slip_number' => $packingSlipNumber,
                'submission_token' => $submissionToken,
                'notes' => $notes,
            ]);

            $fullyReceived = true;

            // Process products in a consistent order.
            foreach ($items as $itemId => $item) {
                $quantity = $validatedQuantities[$itemId] ?? 0;

                $alreadyReceived = (int) $item->receiptItems
                    ->sum('quantity_received');

                if ($quantity > 0) {
                    $receipt->items()->create([
                        'purchase_item_id' => $item->id,
                        'quantity_received' => $quantity,
                    ]);

                    $this->applyReceivedStock(
                        $purchase,
                        $item,
                        $quantity
                    );
                }

                if (
                    $alreadyReceived + $quantity
                    !== $item->quantity
                ) {
                    $fullyReceived = false;
                }
            }

            // Record packing slip attachment metadata.
            foreach ($attachments as $attachment) {
                $receipt->attachments()->create([
                    'file_path' => $attachment['file_path'],
                    'original_filename' =>
                        $attachment['original_filename'],
                    'mime_type' =>
                        $attachment['mime_type'] ?? null,
                    'file_size' =>
                        $attachment['file_size'] ?? null,
                ]);
            }

            // Automatically determine fulfillment status.
            $purchase->update([
                'status' => $fullyReceived
                    ? PurchaseStatus::RECEIVED
                    : PurchaseStatus::PARTIALLY_RECEIVED,
            ]);

            return $receipt->load([
                'items',
                'attachments',
            ]);
        });
    }

    private function applyReceivedStock(
        Purchase $purchase,
        PurchaseItem $item,
        int $quantity
    ): void {
        $product = Product::query()
            ->lockForUpdate()
            ->findOrFail($item->product_id);

        // Increase stock only by the current delivery.
        $product->increment('quantity', $quantity);

        // Preserve existing purchase price functionality.
        $updateData = [
            'purchase_price' => $item->unit_price,
        ];

        $priceChangeLog = '';

        if (
            (float) $product->purchase_price
            !== (float) $item->unit_price
        ) {
            $oldBuy = format_money(
                $product->purchase_price ?? 0
            );

            $newBuy = format_money($item->unit_price);

            $priceChangeLog .=
                "\n- Buying Price: {$oldBuy} -> {$newBuy}";
        }

        if ($item->selling_price) {
            $updateData['selling_price'] = $item->selling_price;

            if (
                (float) $product->selling_price
                !== (float) $item->selling_price
            ) {
                $oldSell = format_money(
                    $product->selling_price ?? 0
                );

                $newSell = format_money(
                    $item->selling_price
                );

                $priceChangeLog .=
                    "\n- Selling Price: {$oldSell} -> {$newSell}";
            }
        }

        if ($priceChangeLog !== '') {
            $timestamp = now()->format('Y-m-d H:i');

            $reference = $purchase->invoice_number
                ? "Invoice #{$purchase->invoice_number}"
                : "Purchase #{$purchase->id}";

            $logHeader =
                "\n\n[System Log - {$timestamp}] "
                . "Price update via {$reference}:";

            $updateData['notes'] = trim(
                ($product->notes ?? '')
                . $logHeader
                . $priceChangeLog
            );
        }

        $product->update($updateData);
    }



    public function markAsPaid(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            $purchase = Purchase::query()
                ->lockForUpdate()
                ->findOrFail($purchase->id);
            if ($purchase->status !== PurchaseStatus::RECEIVED) {
                throw PurchaseException::invalidStatus('pay', $purchase->status->label(), ['id' => $purchase->id]);
            }

            // Strict Validation for Payment
            if (empty($purchase->invoice_number)) {
                throw PurchaseException::missingReference('Invoice Number', ['id' => $purchase->id]);
            }

            if (empty($purchase->proof_image)) {
                throw PurchaseException::missingReference('Proof Image', ['id' => $purchase->id]);
            }

            $purchase->update(['status' => PurchaseStatus::PAID]);

            $this->financeService->recordExpenseFromPurchase($purchase);
        });
    }

    public function cancelPurchase(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            $purchase = Purchase::query()
                ->lockForUpdate()
                ->findOrFail($purchase->id);
            if (!in_array($purchase->status, [
                PurchaseStatus::DRAFT,
                PurchaseStatus::ORDERED,
            ])) {
                throw PurchaseException::invalidStatus('cancel', $purchase->status->label(), ['id' => $purchase->id]);
            }

            $purchase->update(['status' => PurchaseStatus::CANCELLED]);

            $this->financeService->voidTransaction($purchase);
        });
    }

    public function restoreToDraft(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            $purchase = Purchase::query()
                ->lockForUpdate()
                ->findOrFail($purchase->id);
            if ($purchase->status !== PurchaseStatus::CANCELLED) {
                throw PurchaseException::invalidStatus('restore', $purchase->status->label(), ['id' => $purchase->id]);
            }

            $purchase->update(['status' => PurchaseStatus::DRAFT]);
        });
    }

    private function syncItems(Purchase $purchase, array $items): void
    {
        $total = 0;

        foreach ($items as $itemData) {
            $subtotal = $itemData->quantity * $itemData->unit_price;

            PurchaseItem::create([
                'purchase_id' => $purchase->id,
                'product_id' => $itemData->product_id,
                'quantity' => $itemData->quantity,
                'unit_price' => $itemData->unit_price,
                'subtotal'    => $subtotal,
                'selling_price' => $itemData->selling_price,
            ]);

            $total += $subtotal;
        }

        $purchase->update(['total' => $total]);
    }
}
