<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\DTOs\PurchaseData;
use Illuminate\Http\Request;
use App\Enums\PurchaseStatus;
use App\Services\PurchaseService;
use Illuminate\Support\Facades\Auth;
use App\Exceptions\PurchaseException;
use App\Http\Requests\StorePurchaseRequest;
use App\Http\Requests\UpdatePurchaseRequest;
use App\Http\Requests\ReceivePurchaseRequest;
use App\Models\PurchaseReceiptAttachment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Exceptions\SubmissionConflictException;

class PurchaseController extends Controller
{
    protected PurchaseService $service;

    public function __construct(PurchaseService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        return view('purchases.index');
    }


    public function orders()
    {
        $orders = Purchase::query()
            ->whereIn('status', [
                PurchaseStatus::ORDERED->value,
                PurchaseStatus::PARTIALLY_RECEIVED->value,
            ])
            ->with([
                'supplier',
                'items.product.unit',
                'items.receiptItems',
            ])
            ->orderBy('purchase_date', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(20);

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $item->setRelation('purchase', $order);
            }
        }

        return view('purchases.orders', compact('orders'));
    }

    public function receiveForm(Purchase $purchase)
    {
        if (!in_array($purchase->status, [
            PurchaseStatus::DRAFT,
            PurchaseStatus::ORDERED,
            PurchaseStatus::PARTIALLY_RECEIVED,
        ])) {
            return redirect()
                ->route('purchases.show', $purchase)
                ->with(
                    'error',
                    'This purchase is not available for receiving.'
                );
        }

        $purchase->load([
            'supplier',
            'items.product.unit',
            'items.receiptItems',
        ]);

        foreach ($purchase->items as $item) {
            $item->setRelation('purchase', $purchase);
        }

        $submissionToken = (string) Str::uuid();

        return view('purchases.receive', compact(
            'purchase',
            'submissionToken'
        ));
    }


    public function receiveOrder(
        ReceivePurchaseRequest $request,
        Purchase $purchase
    ) {
        return $this->processDelivery($request, $purchase);
    }


    public function create()
    {
        return view('purchases.create', [
            'purchase' => new Purchase(),
            'statuses' => PurchaseStatus::cases(),
            'submissionToken' => (string) Str::uuid(),
        ]);
    }

    private function existingPurchaseSubmission(
        string $submissionToken,
        string $submissionHash,
        int $userId
    ): ?Purchase {
        $purchase = Purchase::query()
            ->where('submission_token', $submissionToken)
            ->first();

        if (!$purchase) {
            return null;
        }

        if (
            $purchase->created_by !== $userId
            || !$purchase->submission_hash
            || !hash_equals(
                $purchase->submission_hash,
                $submissionHash
            )
        ) {
            throw new SubmissionConflictException(
                'This purchase submission has already been used. '
                . 'Review existing purchases before starting a new purchase.'
            );
        }

        return $purchase;
    }

    private function purchaseSubmissionResponse(
        Purchase $purchase,
        string $action,
        bool $duplicate = false
    ) {
        if (
            $action === 'receive'
            && in_array($purchase->status, [
                PurchaseStatus::DRAFT,
                PurchaseStatus::ORDERED,
                PurchaseStatus::PARTIALLY_RECEIVED,
            ], true)
        ) {
            return redirect()
                ->route('purchases.receive', $purchase)
                ->with(
                    'success',
                    $duplicate
                        ? 'Purchase already exists. No duplicate was created.'
                        : 'Purchase created successfully. '
                        . 'Confirm delivery quantities to update inventory.'
                );
        }

        return redirect()
            ->route('purchases.show', $purchase)
            ->with(
                'success',
                $duplicate
                    ? 'Purchase already exists. No duplicate was created.'
                    : 'Order recorded successfully. Inventory unchanged.'
            );
    }

    private function cleanupUnusedPurchaseProof(
        ?string $path
    ): void {
        if (!$path) {
            return;
        }

        try {
            $isReferenced = Purchase::query()
                ->where('proof_image', $path)
                ->exists();

            if (!$isReferenced) {
                if (!Storage::disk('public')->delete($path)) {
                    report(new \RuntimeException(
                        'Unable to remove unused purchase proof.'
                    ));
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
    private function purchaseSubmissionHash(
        PurchaseData $purchaseData,
        string $action,
        ?string $proofHash
    ): string {
        $payload = [
            'submission_action' => $action,
            'supplier_id' => $purchaseData->supplier_id,
            'purchase_date' => $purchaseData->purchase_date->toDateString(),
            'due_date' => $purchaseData->due_date?->toDateString(),
            'invoice_number' => $purchaseData->invoice_number,
            'notes' => $purchaseData->notes,
            'proof_hash' => $proofHash,
            'items' => array_values(array_map(
                fn ($item) => [
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'selling_price' => $item->selling_price,
                ],
                $purchaseData->items
            )),
        ];

        return hash(
            'sha256',
            json_encode(
                $payload,
                JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION
            )
        );
    }

    public function store(StorePurchaseRequest $request)
    {
        $proofPath = null;

        try {
            $data = $request->validated();

            $userId = (int) $request->user()->id;
            $action = $data['submission_action'];
            $submissionToken = strtolower($data['submission_token']);

            $proofHash = null;

            if ($request->hasFile('proof_image')) {
                $proofHash = hash_file(
                    'sha256',
                    $request->file('proof_image')->getRealPath()
                );

                if ($proofHash === false) {
                    throw new \RuntimeException(
                        'Unable to read purchase proof.'
                    );
                }
            }

            unset(
                $data['submission_action'],
                $data['submission_token']
            );

            $data['proof_image'] = null;
            $data['status'] = PurchaseStatus::DRAFT->value;

            $purchaseData = PurchaseData::fromArray($data);

            $submissionHash = $this->purchaseSubmissionHash(
                $purchaseData,
                $action,
                $proofHash
            );

            // Check for an existing submission before uploading files.
            $existingPurchase = $this->existingPurchaseSubmission(
                $submissionToken,
                $submissionHash,
                $userId
            );

            if ($existingPurchase) {
                return $this->purchaseSubmissionResponse(
                    $existingPurchase,
                    $action,
                    true
                );
            }

            // Preserve invoice uniqueness for new purchases.
            if (
                $purchaseData->invoice_number !== null
                && Purchase::query()
                    ->where(
                        'invoice_number',
                        $purchaseData->invoice_number
                    )
                    ->exists()
            ) {
                // A concurrent retry may have just completed.
                $existingPurchase = $this->existingPurchaseSubmission(
                    $submissionToken,
                    $submissionHash,
                    $userId
                );

                if ($existingPurchase) {
                    return $this->purchaseSubmissionResponse(
                        $existingPurchase,
                        $action,
                        true
                    );
                }

                return back()
                    ->withInput()
                    ->withErrors([
                        'invoice_number' =>
                            'This invoice number is already in use.',
                    ]);
            }

            // Store proof only when creating a new purchase.
            if ($request->hasFile('proof_image')) {
                $proofPath = $request->file('proof_image')
                    ->store('proofs', 'public');

                if (!$proofPath) {
                    throw new \RuntimeException(
                        'Unable to store purchase proof.'
                    );
                }

                $purchaseData->proof_image = $proofPath;
            }

            try {
                $purchase = \Illuminate\Support\Facades\DB::transaction(
                    function () use (
                        $purchaseData,
                        $userId,
                        $action,
                        $submissionToken,
                        $submissionHash
                    ) {
                        $purchase = $this->service->createPurchase(
                            $purchaseData,
                            $userId,
                            $submissionToken,
                            $submissionHash
                        );

                        if ($action === 'order') {
                            $this->service->markAsOrdered($purchase);
                        }

                        return $purchase->refresh();
                    }
                );

            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                // The database prevents simultaneous duplicate creation.
                $existingPurchase = $this->existingPurchaseSubmission(
                    $submissionToken,
                    $submissionHash,
                    $userId
                );

                if ($existingPurchase) {
                    return $this->purchaseSubmissionResponse(
                        $existingPurchase,
                        $action,
                        true
                    );
                }

                if (
                    $purchaseData->invoice_number !== null
                    && Purchase::query()
                        ->where(
                            'invoice_number',
                            $purchaseData->invoice_number
                        )
                        ->exists()
                ) {
                    return back()
                        ->withInput()
                        ->withErrors([
                            'invoice_number' =>
                                'This invoice number is already in use.',
                        ]);
                }

                throw $e;
            }

            return $this->purchaseSubmissionResponse(
                $purchase,
                $action
            );

        } catch (SubmissionConflictException $e) {
            return redirect()
                ->route('purchases.index')
                ->with('error', $e->getMessage());

        } catch (PurchaseException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Unable to create purchase. '
                    . 'Please review existing purchases before trying again.'
                );

        } finally {
            $this->cleanupUnusedPurchaseProof(
                $proofPath ?: null
            );
        }
    }

    public function show(Purchase $purchase)
    {
        $purchase->load([
            'supplier',
            'creator',
            'items.product.unit',
            'items.receiptItems',
            'receipts.receiver',
            'receipts.items.purchaseItem.product.unit',
            'receipts.attachments',
        ]);

        foreach ($purchase->items as $item) {
            $item->setRelation('purchase', $purchase);
        }

        return view('purchases.show', compact('purchase'));
    }


    public function edit(Purchase $purchase)
    {
        if (!in_array($purchase->status, [PurchaseStatus::DRAFT, PurchaseStatus::ORDERED])) {
            abort(403, 'Only draft or ordered purchases can be edited.');
        }

        // Load relationships needed for the form
        $purchase->load('items.product', 'supplier');

        return view('purchases.edit', [
            'purchase' => $purchase,
            'statuses' => PurchaseStatus::cases(),
        ]);
    }

    public function update(UpdatePurchaseRequest $request, Purchase $purchase)
    {
        try {
            $proofPath = $purchase->proof_image;
            if ($request->hasFile('proof_image')) {
                $proofPath = $request->file('proof_image')->store('proofs', 'public');
            }

            $data = $request->validated();
            $data['proof_image'] = $proofPath;
            $data['status'] = $purchase->status->value; // Preserve existing status

            $purchaseData = PurchaseData::fromArray($data);

            $this->service->updatePurchase($purchase, $purchaseData);

            return redirect()->route('purchases.show', $purchase)
                ->with('success', 'Purchase updated successfully.');

        } catch (PurchaseException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Error updating purchase: ' . $e->getMessage());
        }
    }

    public function destroy(Purchase $purchase)
    {
        try {
            $this->service->deletePurchase($purchase);
            return redirect()->route('purchases.index')->with('success', 'Purchase deleted successfully.');
        } catch (PurchaseException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', 'Error deleting purchase: ' . $e->getMessage());
        }
    }

    public function markOrdered(Purchase $purchase)
    {
        try {
            $this->service->markAsOrdered($purchase);
            return back()->with('success', 'Purchase marked as ordered.');
        } catch (PurchaseException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', 'Error marking as ordered: ' . $e->getMessage());
        }
    }


    public function markReceived(
        ReceivePurchaseRequest $request,
        Purchase $purchase
    ) {
        return $this->processDelivery($request, $purchase);
    }

    private function processDelivery(
        ReceivePurchaseRequest $request,
        Purchase $purchase
    ) {
        $data = $request->validated();

        $attachments = [];
        $storedPaths = [];

        try {
            // Store packing slips on the private disk.
            foreach (($request->file('attachments') ?? []) as $file) {
                $path = $file->store(
                    'purchase-receipts/' . $purchase->id,
                    'local'
                );

                if (!$path) {
                    throw new \RuntimeException(
                        'Unable to store a packing slip attachment.'
                    );
                }

                $storedPaths[] = $path;

                $attachments[] = [
                    'file_path' => $path,
                    'original_filename' =>
                        $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ];
            }

            // Record the delivery and update inventory.
            $receipt = $this->service->receiveDelivery(
                purchase: $purchase,
                quantities: $data['quantities'],
                userId: (int) $request->user()->id,
                receivedDate: $data['received_date'],
                submissionToken: $data['submission_token'],
                packingSlipNumber:
                $data['packing_slip_number'] ?? null,
                notes: $data['notes'] ?? null,
                attachments: $attachments
            );


        } catch (SubmissionConflictException $e) {
            $this->cleanupUnusedReceiptFiles($storedPaths);

            return redirect()
                ->route('purchases.show', $purchase)
                ->with('error', $e->getMessage());

        } catch (PurchaseException $e) {
            $this->cleanupUnusedReceiptFiles($storedPaths);

            return redirect()
                ->route('purchases.receive', $purchase)
                ->withInput()
                ->with('error', $e->getMessage());


        } catch (\Throwable $e) {
            $this->cleanupUnusedReceiptFiles($storedPaths);

            report($e);

            return redirect()
                ->route('purchases.show', $purchase)
                ->with(
                    'error',
                    'Unable to confirm the delivery result. '
                    . 'Review the delivery history before trying again.'
                );
        }

        // Remove unused uploads from duplicate submissions.
        $this->cleanupUnusedReceiptFiles($storedPaths);


        $message = $receipt->wasRecentlyCreated
            ? "Delivery #{$receipt->id} recorded successfully. "
            . 'Inventory updated.'
            : "Delivery #{$receipt->id} was already recorded. "
            . 'No additional inventory changes were made.';

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', $message);
    }

    private function cleanupUnusedReceiptFiles(
        array $paths
    ): void {
        foreach ($paths as $path) {
            try {
                $isReferenced = PurchaseReceiptAttachment::query()
                    ->where('file_path', $path)
                    ->exists();

                if (!$isReferenced) {
                    if (!Storage::disk('local')->delete($path)) {
                        report(new \RuntimeException(
                            'Unable to remove unused receipt attachment.'
                        ));
                    }
                }

            } catch (\Throwable $e) {
                report($e);
            }
        }
    }


    public function downloadReceiptAttachment(
        Purchase $purchase,
        PurchaseReceiptAttachment $attachment
    ) {
        // Confirm that the attachment belongs to this purchase.
        $belongsToPurchase = $purchase->receipts()
            ->whereKey($attachment->purchase_receipt_id)
            ->exists();

        abort_unless($belongsToPurchase, 404);

        // Confirm that the stored file still exists.
        $disk = Storage::disk('local');

        abort_unless(
            $disk->exists($attachment->file_path),
            404,
            'Packing slip attachment not found.'
        );

        // Remove potentially unsafe characters from the filename.
        $filename = basename(
            str_replace('\\', '/', $attachment->original_filename)
        );

        $filename = preg_replace(
            '/[^A-Za-z0-9._ -]/',
            '_',
            $filename
        );

        $filename = trim($filename, " .");

        if ($filename === '') {
            $filename = 'packing-slip-' . $attachment->id;
        }

        return $disk->download(
            $attachment->file_path,
            $filename
        );
    }


    public function cancel(Purchase $purchase)
    {
        try {
            $this->service->cancelPurchase($purchase);
            return back()->with('success', 'Purchase order cancelled.');
        } catch (PurchaseException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', 'Error cancelling purchase: ' . $e->getMessage());
        }
    }

    public function markPaid(Purchase $purchase)
    {
        try {
            $this->service->markAsPaid($purchase);
            return back()->with('success', 'Purchase marked as paid.');
        } catch (PurchaseException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', 'Error marking as paid: ' . $e->getMessage());
        }
    }

    public function restoreToDraft(Purchase $purchase)
    {
        try {
            $this->service->restoreToDraft($purchase);
            return back()->with('success', 'Purchase restored to draft.');
        } catch (PurchaseException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', 'Error restoring purchase: ' . $e->getMessage());
        }
    }
}
