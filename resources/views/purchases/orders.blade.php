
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

            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @forelse ($orders as $order)

                <div class="bg-white rounded-lg shadow border border-gray-200 overflow-hidden">

                    <!-- Order Header -->
                    <div class="p-4 bg-gray-50 border-b flex justify-between items-center">

                        <div>
                            <h3 class="font-semibold text-gray-900">
                                Order #{{ $order->id }}
                            </h3>

                            <p class="text-sm text-gray-600">
                                {{ $order->supplier?->name ?? 'Unknown Supplier' }}
                            </p>

                            <p class="text-xs text-gray-500 mt-1">
                                Ordered: {{ \Carbon\Carbon::parse($order->purchase_date)->format('m/d/Y') }}
                            </p>
                        </div>

                        <span class="rounded-full bg-blue-100 text-blue-700 px-3 py-1 text-xs font-medium">
                            Awaiting Delivery
                        </span>

                    </div>

                    <!-- Products -->
                    <div class="overflow-x-auto">

                        <table class="min-w-full divide-y divide-gray-200">

                            <thead>
                            <tr>
                                <th class="px-6 py-3 text-left text-xs text-gray-500 uppercase">
                                    Product
                                </th>

                                <th class="px-6 py-3 text-center text-xs text-gray-500 uppercase">
                                    Current Stock
                                </th>

                                <th class="px-6 py-3 text-center text-xs text-gray-500 uppercase">
                                    Quantity Ordered
                                </th>

                                <th class="px-6 py-3 text-center text-xs text-gray-500 uppercase">
                                    Stock After Receipt
                                </th>
                            </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">

                            @foreach ($order->items as $item)
                                <tr>

                                    <td class="px-6 py-4 text-sm font-medium">
                                        {{ $item->product?->name ?? 'Unknown Product' }}
                                    </td>

                                    <td class="px-6 py-4 text-sm text-center">
                                        {{ $item->product?->quantity ?? 0 }}
                                    </td>

                                    <td class="px-6 py-4 text-sm text-center font-semibold text-blue-700">
                                        {{ $item->quantity }}
                                        {{ $item->product?->unit?->symbol ?? '' }}
                                    </td>

                                    <td class="px-6 py-4 text-sm text-center font-semibold text-green-700">
                                        {{ ($item->product?->quantity ?? 0) + $item->quantity }}
                                    </td>

                                </tr>
                            @endforeach

                            </tbody>

                        </table>

                    </div>

                    <!-- Notes -->
                    @if ($order->notes)
                        <div class="px-6 py-3 text-sm text-gray-600 border-t">
                            {{ $order->notes }}
                        </div>
                    @endif

                    <!-- Actions -->
                    <div class="p-4 border-t flex items-center justify-end gap-3">

                        <x-secondary-button
                            href="{{ route('purchases.show', $order) }}"
                        >
                            View Details
                        </x-secondary-button>

                        <form
                            method="POST"
                            action="{{ route('orders.receive', $order) }}"
                            onsubmit="return confirm('Confirm that ALL materials in this order have physically arrived?');"
                        >
                            @csrf
                            @method('PATCH')

                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-md bg-green-600 hover:bg-green-700 px-4 py-2 text-sm font-medium text-white"
                            >
                                Receive Order
                            </button>

                        </form>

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

