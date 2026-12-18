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
            ->where('status', PurchaseStatus::ORDERED->value)
            ->with(['supplier', 'items.product.unit'])
            ->orderBy('purchase_date', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(20);

        return view('purchases.orders', compact('orders'));
    }

    public function receiveOrder(Purchase $purchase)
    {
        try {
            \Illuminate\Support\Facades\DB::transaction(
                function () use ($purchase) {

                    $purchase = Purchase::query()
                        ->lockForUpdate()
                        ->findOrFail($purchase->id);

                    if ($purchase->status !== PurchaseStatus::ORDERED) {
                        throw PurchaseException::invalidStatus(
                            'receive',
                            $purchase->status->label(),
                            ['id' => $purchase->id]
                        );
                    }

                    $this->service->markAsReceived($purchase);
                }
            );

            return redirect()
                ->route('orders.index')
                ->with('success', 'Order received successfully. Inventory updated.');

        } catch (PurchaseException $e) {
            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {
            report($e);

            return back()->with(
                'error',
                'Unable to receive the order. Please try again.'
            );
        }
    }

    public function create()
    {
        return view('purchases.create', [
            'purchase' => new Purchase(),
            'statuses' => PurchaseStatus::cases(),
        ]);
    }


    public function store(StorePurchaseRequest $request)
    {
        try {
            $proofPath = null;

            if ($request->hasFile('proof_image')) {
                $proofPath = $request->file('proof_image')
                    ->store('proofs', 'public');
            }

            $data = $request->validated();

            $data['proof_image'] = $proofPath;
            $data['status'] = PurchaseStatus::DRAFT->value;

            $action = $data['submission_action'];

            unset($data['submission_action']);

            $purchaseData = PurchaseData::fromArray($data);

            $purchase = \Illuminate\Support\Facades\DB::transaction(
                function () use ($purchaseData, $action) {

                    $purchase = $this->service->createPurchase(
                        $purchaseData,
                        Auth::id()
                    );

                    if ($action === 'order') {
                        $this->service->markAsOrdered($purchase);
                    } else {
                        $this->service->markAsReceived($purchase);
                    }

                    return $purchase->refresh();
                }
            );

            return redirect()->route('purchases.show', $purchase)
                ->with(
                    'success',
                    $action === 'order'
                        ? 'Order recorded successfully. Inventory unchanged.'
                        : 'Inventory received successfully. Stock quantities updated.'
                );

        } catch (PurchaseException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Error creating purchase: ' . $e->getMessage());
        }
    }


    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'creator', 'items.product.unit']);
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

    public function markReceived(Request $request, Purchase $purchase)
    {
        $rules = [];

        // Only validate invoice_number if it's not already set on the purchase
        if (empty($purchase->invoice_number)) {
            $rules['invoice_number'] = 'required|string|max:255';
        }

        if (empty($purchase->proof_image)) {
            $rules['proof_image'] = 'required|image|max:2048'; // 2MB Max
        }

        $request->validate($rules);

        $request->validate($rules);

        try {
            $updateData = [];

            if ($request->filled('invoice_number')) {
                $updateData['invoice_number'] = $request->invoice_number;
            }

            if ($request->hasFile('proof_image')) {
                $updateData['proof_image'] = $request->file('proof_image')->store('proofs', 'public');
            }

            if (!empty($updateData)) {
                $purchase->update($updateData);
            }

            $this->service->markAsReceived($purchase);

            return back()->with('success', 'Purchase received and stock updated.');

        } catch (PurchaseException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', 'Error receiving purchase: ' . $e->getMessage());
        }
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
