
<x-app-layout title="Inventory Dashboard">

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-foreground leading-tight">
            Inventory Dashboard
        </h2>
    </x-slot>

    <div class="py-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Inventory Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                <!-- Active Products -->
                <div class="rounded-xl border bg-card text-card-foreground shadow-sm">
                    <div class="p-4 flex justify-between items-center pb-2">
                        <h3 class="text-sm font-medium">Active Products</h3>
                        <x-heroicon-o-cube class="h-4 w-4 text-gray-500" />
                    </div>

                    <div class="p-4 pt-0">
                        <div class="text-2xl font-bold">
                            {{ number_format($overview['active_products']) }}
                        </div>

                        <div class="flex justify-between items-center mt-1">
                            <p class="text-xs text-muted-foreground">
                                Active inventory products
                            </p>

                            <a href="{{ route('products.index') }}"
                               class="text-xs font-medium hover:underline">
                                View
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Low Stock Alert -->
                <div class="rounded-xl border bg-card text-card-foreground shadow-sm">
                    <div class="p-4 flex justify-between items-center pb-2">
                        <h3 class="text-sm font-medium">Low Stock Alert</h3>
                        <x-heroicon-o-exclamation-triangle class="h-4 w-4 text-orange-500" />
                    </div>

                    <div class="p-4 pt-0">
                        <div class="text-2xl font-bold text-orange-600">
                            {{ number_format($overview['low_stock_count']) }}
                        </div>

                        <div class="flex justify-between items-center mt-1">
                            <p class="text-xs text-muted-foreground">
                                At or below minimum stock
                            </p>

                            <a href="{{ route('low-stock.index') }}"
                               class="text-xs font-medium hover:underline">
                                View
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Out of Stock -->
                <div class="rounded-xl border bg-card text-card-foreground shadow-sm">
                    <div class="p-4 flex justify-between items-center pb-2">
                        <h3 class="text-sm font-medium">Out of Stock</h3>
                        <x-heroicon-o-exclamation-circle class="h-4 w-4 text-red-600" />
                    </div>

                    <div class="p-4 pt-0">
                        <div class="text-2xl font-bold text-red-600">
                            {{ number_format($overview['out_of_stock_count']) }}
                        </div>

                        <p class="text-xs text-muted-foreground mt-1">
                            Products without available stock
                        </p>
                    </div>
                </div>

                <!-- Outstanding Orders -->
                <div class="rounded-xl border bg-card text-card-foreground shadow-sm">
                    <div class="p-4 flex justify-between items-center pb-2">
                        <h3 class="text-sm font-medium">Outstanding Orders</h3>
                        <x-heroicon-o-shopping-cart class="h-4 w-4 text-blue-600" />
                    </div>

                    <div class="p-4 pt-0">
                        <div class="text-2xl font-bold text-blue-600">
                            {{ number_format($overview['outstanding_orders']) }}
                        </div>

                        <div class="flex justify-between items-center mt-1">
                            <p class="text-xs text-muted-foreground">
                                Orders awaiting delivery
                            </p>

                            <a href="{{ route('orders.index') }}"
                               class="text-xs font-medium hover:underline">
                                View
                            </a>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Quick Actions -->
            <div class="rounded-xl border bg-card text-card-foreground shadow-sm p-4">

                <h3 class="text-lg font-semibold mb-4">
                    Quick Actions
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                    <a href="{{ route('purchases.create', ['mode' => 'order']) }}"
                       class="flex items-center gap-3 p-4 rounded-lg border hover:bg-gray-50 transition-colors">
                        <x-heroicon-o-shopping-cart class="h-6 w-6 text-blue-600" />

                        <div>
                            <div class="font-medium">New Order</div>
                            <div class="text-xs text-muted-foreground">
                                Record materials ordered
                            </div>
                        </div>
                    </a>

                    <a href="{{ route('purchases.create') }}"
                       class="flex items-center gap-3 p-4 rounded-lg border hover:bg-gray-50 transition-colors">
                        <x-heroicon-o-inbox-arrow-down class="h-6 w-6 text-green-600" />

                        <div>
                            <div class="font-medium">Receive Inventory</div>
                            <div class="text-xs text-muted-foreground">
                                Add incoming materials
                            </div>
                        </div>
                    </a>

                    <a href="{{ route('usage.create') }}"
                       class="flex items-center gap-3 p-4 rounded-lg border hover:bg-gray-50 transition-colors">
                        <x-heroicon-o-clipboard-document-list class="h-6 w-6 text-orange-600" />

                        <div>
                            <div class="font-medium">Record Usage</div>
                            <div class="text-xs text-muted-foreground">
                                Record consumed materials
                            </div>
                        </div>
                    </a>

                </div>
            </div>

            <!-- Low Stock Products -->
            <div class="rounded-xl border bg-card text-card-foreground shadow-sm overflow-hidden">

                <div class="p-4 flex justify-between items-center border-b">
                    <h3 class="text-lg font-semibold">
                        Inventory Requiring Attention
                    </h3>

                    <a href="{{ route('low-stock.index') }}"
                       class="text-sm font-medium hover:underline">
                        View All
                    </a>
                </div>

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200">

                        <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs text-gray-500 uppercase">
                                Product
                            </th>

                            <th class="px-6 py-3 text-center text-xs text-gray-500 uppercase">
                                Current Stock
                            </th>

                            <th class="px-6 py-3 text-center text-xs text-gray-500 uppercase">
                                Minimum Stock
                            </th>

                            <th class="px-6 py-3 text-center text-xs text-gray-500 uppercase">
                                Status
                            </th>
                        </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">

                        @forelse ($lowStockProducts as $product)

                            <tr class="hover:bg-gray-50">

                                <td class="px-6 py-4 text-sm">
                                    <div class="font-medium">
                                        {{ $product['name'] }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{ $product['sku'] ?? '' }}
                                    </div>
                                </td>

                                <td class="px-6 py-4 text-sm text-center font-semibold">
                                    {{ number_format($product['quantity']) }}
                                </td>

                                <td class="px-6 py-4 text-sm text-center">
                                    {{ number_format($product['min_stock']) }}
                                </td>

                                <td class="px-6 py-4 text-center">

                                    @if ($product['quantity'] <= 0)
                                        <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs font-medium">
                                                Out of Stock
                                            </span>
                                    @else
                                        <span class="bg-orange-100 text-orange-700 px-3 py-1 rounded-full text-xs font-medium">
                                                Low Stock
                                            </span>
                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="4"
                                    class="px-6 py-10 text-center text-green-700">
                                    All active products are above their minimum stock levels.
                                </td>
                            </tr>

                        @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

            <!-- Usage Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                <div class="rounded-xl border bg-card text-card-foreground shadow-sm p-4">
                    <h3 class="text-sm font-medium">Usage Today</h3>

                    <div class="text-2xl font-bold mt-2">
                        {{ number_format($overview['usage_today']) }}
                    </div>

                    <p class="text-xs text-muted-foreground mt-1">
                        Usage submissions recorded for today
                    </p>
                </div>

                <div class="rounded-xl border bg-card text-card-foreground shadow-sm p-4">
                    <h3 class="text-sm font-medium">Usage This Week</h3>

                    <div class="text-2xl font-bold mt-2">
                        {{ number_format($overview['usage_this_week']) }}
                    </div>

                    <p class="text-xs text-muted-foreground mt-1">
                        Usage submissions Monday through Sunday
                    </p>
                </div>

            </div>

            <!-- Recent Usage -->
            <div class="rounded-xl border bg-card text-card-foreground shadow-sm overflow-hidden">

                <div class="p-4 flex justify-between items-center border-b">
                    <h3 class="text-lg font-semibold">Recent Usage</h3>

                    <a href="{{ route('usage.index') }}"
                       class="text-sm font-medium hover:underline">
                        Usage History
                    </a>
                </div>

                @forelse ($recentUsages as $usage)

                    <div class="p-4 border-b last:border-b-0">

                        <div class="flex justify-between items-center mb-2">
                            <div class="font-medium">
                                {{ $usage->creator?->name ?? 'Unknown' }}
                            </div>

                            <div class="text-xs text-muted-foreground">
                                {{ $usage->usage_date->format('m/d/Y') }}
                            </div>
                        </div>

                        @foreach ($usage->items as $item)

                            <div class="flex justify-between text-sm py-1">
                                <span>
                                    {{ $item->product?->name ?? 'Unknown Product' }}
                                </span>

                                <span class="text-orange-600 font-medium">
                                    -{{ number_format($item->quantity) }}
                                    {{ $item->product?->unit?->symbol ?? '' }}
                                </span>
                            </div>

                        @endforeach

                    </div>

                @empty

                    <div class="p-8 text-center text-muted-foreground">
                        No usage records found.
                    </div>

                @endforelse

            </div>

        </div>
    </div>

</x-app-layout>
