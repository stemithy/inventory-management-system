<x-app-layout title="Receive Delivery">

    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-foreground leading-tight">
                Receive Delivery — Purchase #{{ $purchase->id }}
            </h2>

            <x-secondary-button href="{{ route('purchases.show', $purchase) }}">
                &larr; Purchase Details
            </x-secondary-button>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Success Messages --}}
            @if(session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Immediate Receiving Instructions --}}
            @if($purchase->status === \App\Enums\PurchaseStatus::DRAFT)
                <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700">
                    <p class="font-semibold mb-1">
                        Step 2 of 2 — Confirm Delivery
                    </p>

                    <p>
                        Your purchase has been saved as a draft.
                        Confirm the quantities physically received
                        and attach any applicable packing slips.
                    </p>

                    <p class="mt-2">
                        Inventory will remain unchanged until
                        you confirm this delivery.
                    </p>
                </div>
            @endif
            {{-- Error Messages --}}
            @if(session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-700">
                    <p class="font-semibold mb-2">
                        Please correct the following:
                    </p>

                    <ul class="list-disc pl-5 text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Purchase Information --}}
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">

                <div class="flex justify-between items-start">

                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            Purchase #{{ $purchase->id }}
                        </h3>

                        <p class="text-sm text-gray-600 mt-1">
                            {{ $purchase->supplier?->name ?? 'Unknown Supplier' }}
                        </p>

                        <p class="text-xs text-gray-500 mt-1">
                            Purchase Date:
                            {{ $purchase->purchase_date->format('m/d/Y') }}
                        </p>
                    </div>

                    <span class="px-3 py-1 rounded-full text-xs font-medium border {{ $purchase->status->color() }}">
                        {{ $purchase->status->label() }}
                    </span>

                </div>

                @if($purchase->notes)
                    <div class="mt-4 rounded-md bg-gray-50 border border-gray-100 p-3 text-sm text-gray-600">
                        {{ $purchase->notes }}
                    </div>
                @endif


            </div>

            {{-- Prepare Receiving Data --}}
            @php
                $receivingItems = $purchase->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'outstanding' => (int) $item->outstanding_quantity,
                        'receiving' => max(
                            0,
                            min(
                                (int) $item->outstanding_quantity,
                                (int) old('quantities.' . $item->id, 0)
                            )
                        ),
                    ];
                })->values();
            @endphp

            {{-- Receiving Form --}}
            <form
                method="POST"
                action="{{ route('purchases.mark-received', $purchase) }}"
                enctype="multipart/form-data"
                x-data="{
                    items: @js($receivingItems),
                    submitting: false,

                    receiveAll() {
                        this.items.forEach(item => {
                            item.receiving = item.outstanding;
                        });
                    },

                    clearAll() {
                        this.items.forEach(item => {
                            item.receiving = 0;
                        });
                    },

                    quantity(item) {
                        return Number(item.receiving) || 0;
                    },

                    get validQuantities() {
                        return this.items.every(item =>
                            Number.isInteger(Number(item.receiving))
                            && Number(item.receiving) >= 0
                            && Number(item.receiving) <= item.outstanding
                        );
                    },

                    get receivingLines() {
                        return this.items.filter(item =>
                            this.quantity(item) > 0
                        ).length;
                    },

                    get remainingLines() {
                        return this.items.filter(item =>
                            item.outstanding - this.quantity(item) > 0
                        ).length;
                    },

                    get fullyReceived() {
                        return this.validQuantities
                            && this.remainingLines === 0;
                    },

                    get canSubmit() {
                        return this.validQuantities
                            && this.receivingLines > 0
                            && !this.submitting;
                    }
                }"
                @submit="
                    if (!canSubmit) {
                        $event.preventDefault();
                    } else if (!confirm('Confirm these quantities have physically arrived?')) {
                        $event.preventDefault();
                    } else {
                        submitting = true;
                    }
                "
                class="space-y-6"
            >

                @csrf
                @method('PATCH')

                <input
                    type="hidden"
                    name="submission_token"
                    value="{{ old('submission_token', $submissionToken) }}"
                >

                {{-- Delivery Quantities --}}
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">

                    <div class="p-4 bg-gray-50 border-b flex flex-wrap justify-between items-center gap-3">

                        <div>
                            <h3 class="font-semibold text-gray-900">
                                Delivery Quantities
                            </h3>

                            <p class="text-xs text-gray-500 mt-1">
                                Enter only the quantities physically received.
                            </p>
                        </div>

                        <div class="flex gap-2">

                            <x-secondary-button
                                type="button"
                                @click="receiveAll()"
                                x-bind:disabled="submitting"
                            >
                                Receive All Remaining
                            </x-secondary-button>

                            <x-secondary-button
                                type="button"
                                @click="clearAll()"
                                x-bind:disabled="submitting"
                            >
                                Clear
                            </x-secondary-button>

                        </div>

                    </div>

                    <div class="overflow-x-auto">

                        <table class="min-w-full divide-y divide-gray-200">

                            <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs text-gray-500 uppercase">
                                    Product
                                </th>

                                <th class="px-4 py-3 text-center text-xs text-gray-500 uppercase">
                                    Current Stock
                                </th>

                                <th class="px-4 py-3 text-center text-xs text-gray-500 uppercase">
                                    Ordered
                                </th>

                                <th class="px-4 py-3 text-center text-xs text-gray-500 uppercase">
                                    Previously Received
                                </th>

                                <th class="px-4 py-3 text-center text-xs text-gray-500 uppercase">
                                    Outstanding
                                </th>

                                <th class="px-4 py-3 text-center text-xs text-gray-500 uppercase">
                                    Receiving Now
                                </th>

                                <th class="px-4 py-3 text-center text-xs text-gray-500 uppercase">
                                    Remaining
                                </th>
                            </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">

                            @foreach($purchase->items as $item)

                                @php
                                    $outstanding = (int) $item->outstanding_quantity;
                                    $unit = $item->product?->unit?->symbol
                                        ?? $item->product?->unit?->name
                                        ?? '';
                                @endphp

                                <tr class="{{ $outstanding === 0 ? 'bg-green-50' : 'hover:bg-gray-50' }}">

                                    <td class="px-4 py-4">

                                        <p class="text-sm font-medium text-gray-900">
                                            {{ $item->product?->name ?? 'Unknown Product' }}
                                        </p>

                                        @if($item->product?->catalog_number)
                                            <p class="text-xs text-gray-500">
                                                Catalog: {{ $item->product->catalog_number }}
                                            </p>
                                        @endif

                                        @if($item->product?->primer_probe_id)
                                            <p class="text-xs text-gray-500">
                                                ID: {{ $item->product->primer_probe_id }}
                                            </p>
                                        @endif

                                        <p class="text-xs text-gray-500">
                                            {{ $unit }}
                                        </p>

                                    </td>

                                    <td class="px-4 py-4 text-sm text-center">
                                        {{ $item->product?->quantity ?? 0 }}
                                    </td>

                                    <td class="px-4 py-4 text-sm text-center font-semibold text-blue-700">
                                        {{ $item->quantity }}
                                    </td>

                                    <td class="px-4 py-4 text-sm text-center font-semibold text-green-700">
                                        {{ $item->received_quantity }}
                                    </td>

                                    <td class="px-4 py-4 text-sm text-center font-semibold text-amber-700">
                                        {{ $outstanding }}
                                    </td>

                                    <td class="px-4 py-4 text-center">

                                        @if($outstanding > 0)

                                            <input
                                                type="number"
                                                name="quantities[{{ $item->id }}]"
                                                aria-label="Receiving quantity for {{ $item->product?->name }}"
                                                min="0"
                                                max="{{ $outstanding }}"
                                                step="1"
                                                required
                                                x-model.number="items[{{ $loop->index }}].receiving"
                                                x-bind:readonly="submitting"
                                                class="w-24 rounded-md border-gray-300 text-center text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            >

                                        @else

                                            <span class="text-xs font-medium text-green-700">
                                                    Complete
                                                </span>

                                            <input
                                                type="hidden"
                                                name="quantities[{{ $item->id }}]"
                                                value="0"
                                            >

                                        @endif

                                    </td>

                                    <td class="px-4 py-4 text-sm text-center font-semibold"
                                        x-bind:class="
                                                items[{{ $loop->index }}].outstanding
                                                - quantity(items[{{ $loop->index }}]) === 0
                                                    ? 'text-green-700'
                                                    : 'text-amber-700'
                                            "
                                        x-text="
                                                items[{{ $loop->index }}].outstanding
                                                - quantity(items[{{ $loop->index }}])
                                            ">
                                    </td>

                                </tr>

                            @endforeach

                            </tbody>

                        </table>

                    </div>

                </div>

                {{-- Delivery Documentation --}}
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-5">

                    <div>
                        <h3 class="font-semibold text-gray-900">
                            Delivery Documentation
                        </h3>

                        <p class="text-sm text-gray-500 mt-1">
                            Packing slips and delivery notes are optional.
                            An invoice is not required to receive inventory.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">

                        <div>
                            <x-input-label
                                for="received_date"
                                value="Receiving Date"
                                required
                            />

                            <input
                                id="received_date"
                                name="received_date"
                                type="date"
                                value="{{ old('received_date', now()->toDateString()) }}"
                                max="{{ now()->toDateString() }}"
                                required
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                            >
                        </div>

                        <div>
                            <x-input-label
                                for="packing_slip_number"
                                value="Packing Slip Number (Optional)"
                            />

                            <input
                                id="packing_slip_number"
                                name="packing_slip_number"
                                type="text"
                                maxlength="255"
                                value="{{ old('packing_slip_number') }}"
                                placeholder="Packing slip reference"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                            >
                        </div>

                    </div>

                    <div>
                        <x-input-label
                            for="attachments"
                            value="Packing Slip Attachments (Optional)"
                        />

                        <input
                            id="attachments"
                            name="attachments[]"
                            type="file"
                            multiple
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            class="mt-2 block w-full text-sm text-gray-500
                                file:mr-4 file:py-2 file:px-4
                                file:rounded-md file:border-0
                                file:text-sm file:font-semibold
                                file:bg-indigo-50 file:text-indigo-700
                                hover:file:bg-indigo-100"
                        >

                        <p class="mt-2 text-xs text-gray-500">
                            PDF, JPG, PNG or WebP.
                            Up to 10 files, 10 MB per file.
                            Files must be selected again if submission fails.
                        </p>
                    </div>

                    <div>
                        <x-input-label
                            for="notes"
                            value="Receiving Notes (Optional)"
                        />

                        <textarea
                            id="notes"
                            name="notes"
                            rows="4"
                            maxlength="5000"
                            placeholder="Backordered materials, damaged items, delivery discrepancies..."
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                        >{{ old('notes') }}</textarea>
                    </div>

                    <div class="rounded-md bg-gray-50 border border-gray-100 p-3">
                        <p class="text-xs text-gray-500 uppercase">
                            Receiving Employee
                        </p>

                        <p class="text-sm font-medium text-gray-900 mt-1">
                            {{ auth()->user()->name }}
                        </p>
                    </div>

                </div>

                {{-- Delivery Summary --}}
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">

                    <h3 class="font-semibold text-gray-900 mb-4">
                        Delivery Summary
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                        <div class="rounded-lg bg-green-50 border border-green-100 p-4">
                            <p class="text-xs font-medium text-green-700 uppercase">
                                Product Lines Receiving
                            </p>

                            <p class="text-2xl font-semibold text-green-700 mt-1"
                               x-text="receivingLines">
                            </p>
                        </div>

                        <div class="rounded-lg bg-amber-50 border border-amber-100 p-4">
                            <p class="text-xs font-medium text-amber-700 uppercase">
                                Product Lines Remaining
                            </p>

                            <p class="text-2xl font-semibold text-amber-700 mt-1"
                               x-text="remainingLines">
                            </p>
                        </div>

                        <div class="rounded-lg bg-gray-50 border border-gray-200 p-4">
                            <p class="text-xs font-medium text-gray-500 uppercase">
                                Resulting Status
                            </p>

                            <p class="text-lg font-semibold mt-1"
                               x-bind:class="receivingLines === 0
                                   ? 'text-gray-600'
                                   : fullyReceived
                                       ? 'text-green-700'
                                       : 'text-amber-700'"
                               x-text="receivingLines === 0
                                   ? 'No Change'
                                   : fullyReceived
                                       ? 'Received'
                                       : 'Partially Received'">
                            </p>
                        </div>

                    </div>

                    <p class="mt-4 text-sm text-gray-500">
                        Inventory will increase only by the quantities
                        entered for this delivery.
                    </p>

                </div>

                {{-- Form Actions --}}
                <div class="flex justify-end items-center gap-3">

                    <x-secondary-button
                        href="{{ route('purchases.show', $purchase) }}"
                    >
                        Cancel
                    </x-secondary-button>

                    <button
                        type="submit"
                        x-bind:disabled="!canSubmit"
                        class="inline-flex items-center gap-2 rounded-md
                            bg-green-600 hover:bg-green-700
                            px-5 py-3 text-sm font-semibold text-white
                            disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <x-heroicon-o-check-circle class="w-5 h-5" />

                        <span x-text="submitting
                            ? 'Recording Delivery...'
                            : 'Confirm Delivery'">
                        </span>
                    </button>

                </div>

            </form>

        </div>
    </div>

</x-app-layout>
