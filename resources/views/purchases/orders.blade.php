<x-app-layout title="Outstanding Orders">

    <x-slot name="header">
        <div class="flex justify-between items-center">

            <h2 class="font-semibold text-xl text-foreground leading-tight">
                Outstanding Orders
            </h2>

            <x-primary-button
                x-data
                x-on:click="window.location.href = '{{ route('purchases.create', ['mode' => 'order']) }}'"
            >
                <x-heroicon-o-plus class="w-4 h-4 mr-2" />
                New Order
            </x-primary-button>

        </div>
    </x-slot>

    <div class="py-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            {{-- Success and Error Messages --}}
            @if(session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @forelse($orders as $order)

                @php
                    $totalLines = $order->items->count();

                    $completedLines = $order->items
                        ->filter(fn ($item) => $item->is_fully_received)
                        ->count();

                    $remainingLines = $totalLines - $completedLines;

                    $progress = $totalLines > 0
                        ? round(($completedLines / $totalLines) * 100)
                        : 0;

                    $partiallyReceived = $order->status
                        === \App\Enums\PurchaseStatus::PARTIALLY_RECEIVED;
                @endphp

                <div class="bg-white rounded-lg shadow border border-gray-200 overflow-hidden">

                    {{-- Order Header --}}
                    <div class="p-4 bg-gray-50 border-b">

                        <div class="flex flex-wrap justify-between items-start gap-3">

                            <div>
                                <h3 class="font-semibold text-gray-900">
                                    Order #{{ $order->id }}
                                </h3>

                                <p class="text-sm text-gray-600">
                                    {{ $order->supplier?->name ?? 'Unknown Supplier' }}
                                </p>

                                <p class="text-xs text-gray-500 mt-1">
                                    Ordered:
                                    {{ $order->purchase_date->format('m/d/Y') }}
                                </p>

                                @if($order->due_date)
                                    <p class="text-xs text-gray-500 mt-1">
                                        Due:
                                        {{ $order->due_date->format('m/d/Y') }}
                                    </p>
                                @endif
                            </div>

                            <span class="rounded-full px-3 py-1 text-xs font-medium
                                {{ $partiallyReceived
                                    ? 'bg-amber-100 text-amber-700'
                                    : 'bg-blue-100 text-blue-700' }}">
                                {{ $partiallyReceived
                                    ? 'Partially Received'
                                    : 'Awaiting Delivery' }}
                            </span>

                        </div>

                        {{-- Delivery Progress --}}
                        <div class="mt-4">

                            <div class="flex justify-between items-center mb-2">

                                <span class="text-xs font-medium text-gray-600">
                                    Delivery Progress
                                </span>

                                <span class="text-xs font-medium text-gray-600">
                                    {{ $completedLines }} of
                                    {{ $totalLines }} product lines complete
                                </span>

                            </div>

                            <div
                                class="w-full bg-gray-200 rounded-full h-2 overflow-hidden"
                                role="progressbar"
                                aria-label="Completed product lines"
                                aria-valuenow="{{ $progress }}"
                                aria-valuemin="0"
                                aria-valuemax="100"
                            >
                                <div
                                    class="bg-green-600 h-2 rounded-full"
                                    style="width: {{ $progress }}%"
                                ></div>
                            </div>

                            <p class="text-xs text-gray-500 mt-2">
                                {{ $remainingLines }}
                                {{ $remainingLines === 1 ? 'product line' : 'product lines' }}
                                awaiting materials
                            </p>

                        </div>

                    </div>

                    {{-- Products --}}
                    <div class="overflow-x-auto">

                        <table class="min-w-full divide-y divide-gray-200">

                            <thead>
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
                                    Received
                                </th>

                                <th class="px-4 py-3 text-center text-xs text-gray-500 uppercase">
                                    Outstanding
                                </th>

                                <th class="px-4 py-3 text-center text-xs text-gray-500 uppercase">
                                    Projected Stock
                                </th>
                            </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">

                            @foreach($order->items as $item)

                                @php
                                    $currentStock = (int) ($item->product?->quantity ?? 0);

                                    $received = (int) $item->received_quantity;

                                    $outstanding = (int) $item->outstanding_quantity;

                                    $projectedStock = $currentStock + $outstanding;

                                    $unit = $item->product?->unit?->symbol
                                        ?? $item->product?->unit?->name
                                        ?? '';
                                @endphp

                                <tr class="{{ $outstanding === 0
                                        ? 'bg-green-50'
                                        : 'hover:bg-gray-50' }}">

                                    {{-- Product Information --}}
                                    <td class="px-4 py-4">

                                        <p class="text-sm font-medium text-gray-900">
                                            {{ $item->product?->name ?? 'Unknown Product' }}
                                        </p>

                                        @if($item->product?->catalog_number)
                                            <p class="text-xs text-gray-500 mt-1">
                                                Catalog: {{ $item->product->catalog_number }}
                                            </p>
                                        @endif

                                        @if($item->product?->primer_probe_id)
                                            <p class="text-xs text-gray-500">
                                                ID: {{ $item->product->primer_probe_id }}
                                            </p>
                                        @endif

                                        @if($unit)
                                            <p class="text-xs text-gray-500">
                                                {{ $unit }}
                                            </p>
                                        @endif

                                    </td>

                                    {{-- Current Stock --}}
                                    <td class="px-4 py-4 text-sm text-center">
                                        {{ number_format($currentStock) }}
                                    </td>

                                    {{-- Ordered --}}
                                    <td class="px-4 py-4 text-sm text-center font-semibold text-blue-700">
                                        {{ number_format($item->quantity) }}
                                    </td>

                                    {{-- Previously Received --}}
                                    <td class="px-4 py-4 text-sm text-center font-semibold text-green-700">
                                        {{ number_format($received) }}
                                    </td>

                                    {{-- Outstanding --}}
                                    <td class="px-4 py-4 text-sm text-center">

                                        @if($outstanding === 0)

                                            <span class="text-xs font-medium text-green-700">
                                                    Complete
                                                </span>

                                        @else

                                            <span class="font-semibold text-amber-700">
                                                    {{ number_format($outstanding) }}
                                                </span>

                                        @endif

                                    </td>

                                    {{-- Projected Stock --}}
                                    <td class="px-4 py-4 text-sm text-center font-semibold text-gray-700">
                                        {{ number_format($projectedStock) }}
                                    </td>

                                </tr>

                            @endforeach

                            </tbody>

                        </table>

                    </div>

                    {{-- Projection Explanation --}}
                    <div class="px-4 py-2 bg-gray-50 border-t text-xs text-gray-500">
                        Projected stock is current stock plus the remaining
                        quantity on this product line, assuming no additional usage.
                    </div>

                    {{-- Order Notes --}}
                    @if($order->notes)

                        <div class="px-4 py-3 text-sm text-gray-600 border-t">

                            <p class="text-xs font-medium text-gray-500 uppercase mb-1">
                                Order Notes
                            </p>

                            {{ $order->notes }}

                        </div>

                    @endif

                    {{-- Actions --}}
                    <div class="p-4 border-t flex flex-wrap items-center justify-end gap-3">

                        <x-secondary-button
                            href="{{ route('purchases.show', $order) }}"
                        >
                            View Details
                        </x-secondary-button>

                        @if($remainingLines > 0)

                            <a
                                href="{{ route('purchases.receive', $order) }}"
                                class="inline-flex items-center gap-2 rounded-md
                                    bg-green-600 hover:bg-green-700
                                    px-4 py-2 text-sm font-medium text-white"
                            >
                                <x-heroicon-o-check-circle class="w-5 h-5" />

                                Receive Delivery
                            </a>

                        @endif

                    </div>

                </div>

            @empty

                <div class="bg-white rounded-lg border border-gray-200 p-12 text-center text-gray-500">

                    <p class="font-medium">
                        No outstanding orders
                    </p>

                    <p class="mt-2 text-sm">
                        All recorded orders have been received, cancelled,
                        or are otherwise no longer outstanding.
                    </p>

                </div>

            @endforelse

            {{ $orders->links() }}

        </div>
    </div>

</x-app-layout>
