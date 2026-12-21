<x-app-layout title="Purchase Details">
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-foreground leading-tight">
                {{ __('Purchase Details') }} #{{ $purchase->invoice_number ?: $purchase->id }}
            </h2>
            <div class="flex items-center gap-2">
                <x-secondary-button href="{{ route('purchases.index') }}">
                    &larr; {{ __('Back to List') }}
                </x-secondary-button>
                @if(in_array($purchase->status, [\App\Enums\PurchaseStatus::DRAFT, \App\Enums\PurchaseStatus::ORDERED]))
                    <x-secondary-button href="{{ route('purchases.edit', $purchase) }}">
                        {{ __('Edit') }}
                    </x-secondary-button>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Main Info Card -->
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden border border-gray-200">
                <div class="p-6">
                    <!-- Header Info -->
                    <div class="flex items-start justify-between border-b border-gray-100 pb-4 mb-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">{{ __('Purchase Information') }}</h3>
                            <p class="text-sm text-gray-500">{{ __('Details of the purchase transaction') }}</p>
                        </div>
                        <div class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-medium border border-slate-200">
                            ID: #{{ $purchase->id }}
                        </div>
                    </div>

                    <!-- Content Grid -->
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <!-- Supplier -->
                        <x-detail-item label="Supplier" :value="$purchase->supplier->name">
                            <x-heroicon-o-building-storefront class="w-4 h-4 text-gray-400" />
                        </x-detail-item>

                        <!-- Invoice -->
                        <x-detail-item label="Invoice Number" :value="$purchase->invoice_number ?? '-'">
                            <x-heroicon-o-document-text class="w-4 h-4 text-gray-400" />
                        </x-detail-item>

                        <!-- Purchase Date -->
                        <x-detail-item label="Purchase Date" :value="$purchase->purchase_date->format('d M Y')">
                            <x-heroicon-o-calendar class="w-4 h-4 text-gray-400" />
                        </x-detail-item>

                        <!-- Due Date -->
                        <x-detail-item label="Due Date" :value="$purchase->due_date ? $purchase->due_date->format('d M Y') : '-'">
                            <x-heroicon-o-calendar class="w-4 h-4 text-gray-400" />
                        </x-detail-item>

                        <!-- Status -->
                        <div>
                            <label class="text-sm font-medium leading-none text-gray-500">Status</label>
                            <div class="mt-1">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $purchase->status->color() }}">
                                    {{ $purchase->status->label() }}
                                </span>
                            </div>
                        </div>

                        <!-- Total Amount -->
                        <x-detail-item label="Total Amount" :value="format_money($purchase->total)">
                            <x-heroicon-o-banknotes class="w-4 h-4 text-gray-400" />
                        </x-detail-item>

                        <!-- Created By -->
                        <x-detail-item label="Created By" :value="$purchase->creator->name ?? 'Unknown'">
                            <x-heroicon-o-user class="w-4 h-4 text-gray-400" />
                        </x-detail-item>

                        <!-- Proof Image -->
                        @if($purchase->proof_image)
                            <div>
                                <label class="text-sm font-medium leading-none text-gray-500">Proof of Receipt</label>
                                <div class="mt-1">
                                    <a href="{{ Storage::url($purchase->proof_image) }}" target="_blank" class="text-indigo-600 hover:underline text-sm flex items-center gap-1">
                                        <x-heroicon-o-paper-clip class="w-4 h-4" />
                                        View Image
                                    </a>
                                </div>
                            </div>
                        @else
                            <x-detail-item label="Proof of Receipt" value="-" />
                        @endif
                    </div>

                    <!-- Notes -->
                    <div class="mt-6 pt-6 border-t border-gray-100">
                        <div class="space-y-1">
                            <label class="text-sm font-medium leading-none text-gray-500">
                                Notes
                            </label>
                            <div class="bg-gray-50 p-3 rounded-md border border-gray-100">
                                <p class="text-sm text-slate-700 italic leading-relaxed">{{ $purchase->notes ?: 'No additional notes.' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Items Table Section -->
                    <div class="mt-6 border-t overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3">Code</th>
                                    <th class="px-6 py-3">Product</th>
                                    <th class="px-6 py-3">Unit</th>
                                    <th class="px-6 py-3 text-center">Ordered</th>
                                    <th class="px-6 py-3 text-center">Received</th>
                                    <th class="px-6 py-3 text-center">Outstanding</th>
                                    <th class="px-6 py-3 text-right">Buying Price</th>
                                    <th class="px-6 py-3 text-right">Selling Price</th>
                                    <th class="px-6 py-3 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($purchase->items as $item)
                                    <tr class="bg-white hover:bg-gray-50">
                                        <td class="px-6 py-4 text-sm text-gray-500">
                                            {{ $item->product->product_code ?? $item->product->sku ?? '-' }}
                                        </td>
                                        <td class="px-6 py-4 font-medium text-gray-900">
                                            {{ $item->product->name }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500">
                                            {{ $item->product->unit->symbol ?? $item->product->unit->name ?? '-' }}
                                        </td>

                                        <td class="px-6 py-4 text-center font-semibold text-blue-700">
                                            {{ number_format($item->quantity) }}
                                        </td>

                                        <td class="px-6 py-4 text-center font-semibold text-green-700">
                                            @if($item->received_quantity === null)
                                                <span class="text-gray-400">Unknown</span>
                                            @else
                                                {{ number_format($item->received_quantity) }}
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 text-center">
                                            @if($item->outstanding_quantity === null)

                                                <span class="text-gray-400">Unknown</span>

                                            @elseif($purchase->status === \App\Enums\PurchaseStatus::CANCELLED)

                                                <span class="text-gray-400">Cancelled</span>

                                            @elseif($item->outstanding_quantity === 0)

                                                <span class="text-xs font-medium text-green-700">
            Complete
        </span>

                                            @else

                                                <span class="font-semibold text-amber-700">
            {{ number_format($item->outstanding_quantity) }}
        </span>

                                            @endif
                                        </td>

                                        <td class="px-6 py-4 text-right">
                                            @money($item->unit_price)
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            @money($item->selling_price)
                                        </td>
                                        <td class="px-6 py-4 text-right font-medium">
                                            @money($item->subtotal)
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-gray-50 font-bold">
                                <tr>
                                    <td colspan="8" class="px-6 py-4 text-right">Total</td>
                                    <td class="px-6 py-4 text-right text-indigo-600 text-lg">
                                        @money($purchase->total)
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Delivery History --}}
            <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">

                {{-- Section Header --}}
                <div class="p-6 border-b border-gray-100">

                    <div class="flex flex-wrap justify-between items-center gap-3">

                        <div>
                            <h3 class="text-lg font-medium text-gray-900">
                                Delivery History
                            </h3>

                            <p class="text-sm text-gray-500 mt-1">
                                Recorded shipments, received quantities,
                                and packing slip documentation.
                            </p>
                        </div>

                        <span class="rounded-full bg-gray-100 text-gray-700 px-3 py-1 text-xs font-medium">
                            {{ $purchase->receipts->count() }}
                            {{ $purchase->receipts->count() === 1
                                ? 'delivery'
                                : 'deliveries' }}
                            recorded
                        </span>

                    </div>

                </div>

                <div class="p-6 space-y-4">

                    @forelse(
                        $purchase->receipts
                            ->sortByDesc('id')
                        as $receipt
                    )

                        <div class="rounded-lg border border-gray-200 overflow-hidden">

                            {{-- Delivery Header --}}
                            <div class="p-4 bg-gray-50 border-b border-gray-200">

                                <div class="flex flex-wrap justify-between items-center gap-3">

                                    <h4 class="font-semibold text-gray-900">
                                        Delivery #{{ $receipt->id }}
                                    </h4>

                                    <span class="text-sm text-gray-600">
                                        {{ $receipt->received_date->format('m/d/Y') }}
                                    </span>

                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">

                                    <div>
                                        <p class="text-xs text-gray-500 uppercase">
                                            Received By
                                        </p>

                                        <p class="text-sm font-medium text-gray-900 mt-1">
                                            {{ $receipt->receiver?->name ?? 'Unknown Employee' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs text-gray-500 uppercase">
                                            Packing Slip Number
                                        </p>

                                        <p class="text-sm font-medium text-gray-900 mt-1">
                                            {{ $receipt->packing_slip_number ?: 'Not recorded' }}
                                        </p>
                                    </div>

                                </div>

                            </div>

                            {{-- Received Products --}}
                            <div class="overflow-x-auto">

                                <table class="min-w-full divide-y divide-gray-200">

                                    <thead>
                                    <tr>

                                        <th class="px-4 py-3 text-left text-xs text-gray-500 uppercase">
                                            Product
                                        </th>

                                        <th class="px-4 py-3 text-center text-xs text-gray-500 uppercase">
                                            Unit
                                        </th>

                                        <th class="px-4 py-3 text-right text-xs text-gray-500 uppercase">
                                            Quantity Received
                                        </th>

                                    </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-200">

                                    @foreach($receipt->items as $receiptItem)

                                        @php
                                            $product = $receiptItem
                                                ->purchaseItem?->product;

                                            $unit = $product?->unit?->symbol
                                                ?? $product?->unit?->name
                                                ?? '-';
                                        @endphp

                                        <tr>

                                            <td class="px-4 py-3">

                                                <p class="text-sm font-medium text-gray-900">
                                                    {{ $product?->name ?? 'Unknown Product' }}
                                                </p>

                                                @if($product?->catalog_number)
                                                    <p class="text-xs text-gray-500">
                                                        Catalog: {{ $product->catalog_number }}
                                                    </p>
                                                @endif

                                                @if($product?->primer_probe_id)
                                                    <p class="text-xs text-gray-500">
                                                        ID: {{ $product->primer_probe_id }}
                                                    </p>
                                                @endif

                                            </td>

                                            <td class="px-4 py-3 text-sm text-gray-500 text-center">
                                                {{ $unit }}
                                            </td>

                                            <td class="px-4 py-3 text-sm font-semibold text-green-700 text-right">
                                                +{{ number_format($receiptItem->quantity_received) }}
                                            </td>

                                        </tr>

                                    @endforeach

                                    </tbody>

                                </table>

                            </div>

                            {{-- Packing Slip Attachments --}}
                            <div class="p-4 border-t border-gray-200">

                                <h5 class="text-xs font-medium text-gray-500 uppercase mb-3">
                                    Packing Slip Attachments
                                </h5>

                                @forelse($receipt->attachments as $attachment)

                                    <a
                                        href="{{ route('purchases.receipt-attachments.download', [
                                            'purchase' => $purchase,
                                            'attachment' => $attachment,
                                        ]) }}"
                                        class="flex items-center justify-between gap-3
                                            rounded-md border border-gray-200
                                            hover:bg-gray-50 p-3 mb-2"
                                    >

                                        <div class="flex items-center gap-2 min-w-0">

                                            <x-heroicon-o-paper-clip class="w-4 h-4 text-gray-500 shrink-0" />

                                            <div class="min-w-0">

                                                <p class="text-sm font-medium text-indigo-600 break-all">
                                                    {{ $attachment->original_filename }}
                                                </p>

                                                @if($attachment->file_size !== null)
                                                    <p class="text-xs text-gray-500">
                                                        {{ number_format($attachment->file_size / 1024, 1) }} KB
                                                    </p>
                                                @endif

                                            </div>

                                        </div>

                                        <span class="text-xs font-medium text-indigo-600 shrink-0">
                                            Download
                                        </span>

                                    </a>

                                @empty

                                    <p class="text-sm text-gray-500">
                                        No packing slip attachments recorded.
                                    </p>

                                @endforelse

                            </div>

                            {{-- Receiving Notes --}}
                            @if($receipt->notes)

                                <div class="p-4 border-t border-gray-200">

                                    <h5 class="text-xs font-medium text-gray-500 uppercase mb-2">
                                        Receiving Notes
                                    </h5>

                                    <div class="rounded-md bg-gray-50 border border-gray-100 p-3">

                                        <p class="text-sm text-gray-700 whitespace-pre-line">{{ $receipt->notes }}</p>

                                    </div>

                                </div>

                            @endif

                            {{-- Audit Timestamp --}}
                            <div class="px-4 py-2 border-t border-gray-200 bg-gray-50">

                                <p class="text-xs text-gray-500">
                                    Recorded:
                                    {{ $receipt->created_at->format('m/d/Y g:i A') }}
                                </p>

                            </div>

                        </div>

                    @empty

                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-6 text-center">

                            @if(in_array($purchase->status, [
                                \App\Enums\PurchaseStatus::RECEIVED,
                                \App\Enums\PurchaseStatus::PAID,
                            ]))

                                <p class="text-sm font-medium text-gray-700">
                                    No individual delivery records available.
                                </p>

                                <p class="text-xs text-gray-500 mt-2">
                                    This purchase may have been processed before
                                    delivery history tracking was introduced.
                                    Historical inventory quantities have not
                                    been adjusted.
                                </p>

                            @else

                                <p class="text-sm font-medium text-gray-700">
                                    No deliveries recorded.
                                </p>

                                <p class="text-xs text-gray-500 mt-2">
                                    Individual shipments will appear here
                                    when deliveries are recorded.
                                </p>

                            @endif

                        </div>

                    @endforelse

                </div>

            </div>

            <!-- Action Buttons Workflow -->
            <div x-data="{
                actionUrl: '',
                actionMethod: '',
                modalTitle: '',
                modalMessage: '',
                confirmButtonText: '',
                confirmButtonClass: '',

                confirmAction(url, method, title, message, btnText, btnClass) {
                    // Manual DOM manipulation to ensure reliability
                    document.getElementById('confirmation-form').action = url;
                    document.getElementById('confirmation-method').value = method;

                    this.modalTitle = title;
                    this.modalMessage = message;
                    this.confirmButtonText = btnText;
                    this.confirmButtonClass = btnClass;
                    $dispatch('open-modal', { name: 'confirmation-modal' });
                }
            }" class="flex flex-col sm:flex-row justify-end gap-4">

                @if($purchase->status === \App\Enums\PurchaseStatus::DRAFT)

                    {{-- Delete Action --}}
                    <x-danger-button
                        type="button"
                        @click="confirmAction('{{ route('purchases.destroy', $purchase) }}', 'DELETE', 'Delete Draft', 'Are you sure you want to delete this draft? This action cannot be undone.', 'Delete Draft', '!bg-red-600 hover:!bg-red-700 focus:!ring-red-500')"
                    >
                        {{ __('Delete Draft') }}
                    </x-danger-button>

                    {{-- Order Action --}}
                    <x-primary-button
                        type="button"
                        class="!bg-sky-600 hover:!bg-sky-700 focus:!ring-sky-500"
                        @click="confirmAction('{{ route('purchases.mark-ordered', $purchase) }}', 'PATCH', 'Mark as Ordered', 'Are you sure you want to mark this purchase as ordered? The stock will not be updated until items are received.', 'Mark as Ordered', '!bg-sky-600 hover:!bg-sky-700 focus:!ring-sky-500')"
                    >
                        {{ __('Mark as Ordered') }}
                    </x-primary-button>

                    {{-- Receive Materials Directly --}}
                    <a
                        href="{{ route('purchases.receive', $purchase) }}"
                        class="inline-flex items-center gap-2 rounded-md
                            bg-green-600 hover:bg-green-700
                            px-4 py-2 text-sm font-medium text-white"
                    >
                        <x-heroicon-o-check-circle class="w-5 h-5" />
                        Receive Delivery
                    </a>

                @elseif($purchase->status === \App\Enums\PurchaseStatus::ORDERED)

                    {{-- Cancel Action --}}
                    <x-secondary-button
                        type="button"
                        class="text-red-600 hover:bg-red-50 border-red-200"
                        @click="confirmAction('{{ route('purchases.cancel', $purchase) }}', 'PATCH', 'Cancel Order', 'Are you sure you want to cancel this order?', 'Cancel Order', '!bg-red-600 hover:!bg-red-700 focus:!ring-red-500')"
                    >
                        {{ __('Cancel Order') }}
                    </x-secondary-button>


                    {{-- Receive Delivery Action --}}
                    <a
                        href="{{ route('purchases.receive', $purchase) }}"
                        class="inline-flex items-center gap-2 rounded-md
                            bg-green-600 hover:bg-green-700
                            px-4 py-2 text-sm font-medium text-white"
                    >
                        <x-heroicon-o-check-circle class="w-5 h-5" />
                        Receive Delivery
                    </a>

                @elseif($purchase->status === \App\Enums\PurchaseStatus::PARTIALLY_RECEIVED)

                    {{-- Receive Additional Delivery --}}
                    <a
                        href="{{ route('purchases.receive', $purchase) }}"
                        class="inline-flex items-center gap-2 rounded-md
                            bg-green-600 hover:bg-green-700
                            px-4 py-2 text-sm font-medium text-white"
                    >
                        <x-heroicon-o-check-circle class="w-5 h-5" />
                        Receive Additional Delivery
                    </a>

                @elseif($purchase->status === \App\Enums\PurchaseStatus::RECEIVED)

                    {{-- Pay Action --}}
                    <x-primary-button
                        type="button"
                        class="!bg-emerald-600 hover:!bg-emerald-700 focus:!ring-emerald-500"
                        @click="confirmAction('{{ route('purchases.mark-paid', $purchase) }}', 'PATCH', 'Mark as Paid', 'Are you sure you want to mark this purchase as paid? This assumes the full amount has been paid.', 'Mark as Paid', '!bg-emerald-600 hover:!bg-emerald-700 focus:!ring-emerald-500')"
                    >
                        <x-heroicon-o-currency-dollar class="w-5 h-5 mr-1" />
                        {{ __('Mark as Paid') }}
                    </x-primary-button>

                @elseif($purchase->status === \App\Enums\PurchaseStatus::CANCELLED)

                    {{-- Restore Action --}}
                    <x-secondary-button
                        type="button"
                        @click="confirmAction('{{ route('purchases.restore-draft', $purchase) }}', 'PATCH', 'Restore to Draft', 'Restore this purchase to Draft status? You can edit it again.', 'Restore to Draft', '!bg-gray-800 hover:!bg-gray-700 text-white')"
                    >
                        {{ __('Restore to Draft') }}
                    </x-secondary-button>

                @endif

                <!-- Shared Confirmation Modal -->
                <x-modal name="confirmation-modal">
                    <div class="p-6" x-data="{ submitting: false }">
                        <h2 class="text-lg font-medium text-gray-900" x-text="modalTitle"></h2>

                        <p class="mt-1 text-sm text-gray-600" x-text="modalMessage"></p>

                        <div class="mt-6 flex justify-end">
                            <x-secondary-button x-on:click="$dispatch('close-modal', { name: 'confirmation-modal' })" x-bind:disabled="submitting">
                                {{ __('Cancel') }}
                            </x-secondary-button>

                            <form id="confirmation-form" method="POST" class="ml-3" x-ref="confirmForm" @submit.prevent>
                                @csrf
                                <input type="hidden" id="confirmation-method" name="_method" value="">

                                <button
                                    type="button"
                                    class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 h-10 px-4 py-2 text-white shadow-sm bg-primary"
                                    x-bind:class="confirmButtonClass + (submitting ? ' opacity-75 cursor-not-allowed' : '')"
                                    x-bind:disabled="submitting"
                                    @click="submitting = true; $refs.confirmForm.submit()"
                                >
                                    <svg x-show="submitting" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span x-text="confirmButtonText"></span>
                                </button>
                            </form>
                        </div>
                    </div>
                </x-modal>

            </div>
        </div>
    </div>
</x-app-layout>
