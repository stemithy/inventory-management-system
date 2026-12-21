
<x-app-layout title="Record Usage">
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-foreground leading-tight">
                Record Usage
            </h2>

            <x-secondary-button href="{{ route('usage.index') }}">
                &larr; Usage History
            </x-secondary-button>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-red-700">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('usage.store') }}"
                x-data="inventoryUsageForm({{ Js::from(old('items', [])) }})"
                @submit="if (!canSubmit || submitting) { $event.preventDefault(); } else { submitting = true; }"
                class="space-y-6"
            >
                @csrf

                <input
                    type="hidden"
                    name="submission_token"
                    value="{{ old('submission_token', $submissionToken) }}"
                >

                <!-- Usage Information -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-gray-50 p-4 rounded-lg border border-gray-200">

                    <div class="space-y-2">
                        <x-input-label
                            for="usage_date"
                            :value="__('Usage Date')"
                            required
                        />

                        <x-text-input
                            id="usage_date"
                            name="usage_date"
                            type="date"
                            :value="old('usage_date', now()->toDateString())"
                            class="block w-full"
                            required
                        />
                    </div>

                    <div class="space-y-2">
                        <x-input-label :value="__('Recorded By')" />

                        <div class="flex h-10 items-center rounded-md border border-gray-200 bg-white px-3 text-sm">
                            {{ Auth::user()->name }}
                        </div>
                    </div>

                </div>

                <!-- Product Search -->
                <div class="space-y-2">
                    <x-input-label :value="__('Search Products to Add')" />

                    <select
                        id="usage_product_search"
                        x-init="initProductSearch($el)"
                        autocomplete="off"
                    ></select>

                    <p
                        x-show="searchMessage"
                        x-text="searchMessage"
                        class="text-sm text-gray-600"
                    ></p>
                </div>

                <!-- Usage Items -->
                <div class="bg-white rounded-lg shadow border border-gray-200 overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200">

                        <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Product
                            </th>

                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                Available
                            </th>

                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                Quantity Used
                            </th>

                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                Remaining
                            </th>

                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                Action
                            </th>
                        </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">

                        <template x-for="(item, index) in items" :key="item.product_id">
                            <tr>
                                <td class="px-6 py-4">

                                    <div
                                        class="font-medium text-sm text-gray-900"
                                        x-text="item.product_name"
                                    ></div>

                                    <div
                                        class="text-xs text-gray-500"
                                        x-text="item.sku || ''"
                                    ></div>

                                    <input type="hidden"
                                           :name="`items[${index}][product_id]`"
                                           :value="item.product_id"
                                    >

                                    <input type="hidden"
                                           :name="`items[${index}][product_name]`"
                                           :value="item.product_name"
                                    >

                                    <input type="hidden"
                                           :name="`items[${index}][sku]`"
                                           :value="item.sku"
                                    >

                                    <input type="hidden"
                                           :name="`items[${index}][available]`"
                                           :value="item.available"
                                    >

                                    <input type="hidden"
                                           :name="`items[${index}][unit]`"
                                           :value="item.unit"
                                    >

                                </td>

                                <td class="px-6 py-4 text-center">
                                    <span x-text="item.available"></span>

                                    <span
                                        class="text-xs text-gray-500"
                                        x-text="item.unit"
                                    ></span>
                                </td>

                                <td class="px-6 py-4 text-center">
                                    <input
                                        type="number"
                                        :name="`items[${index}][quantity]`"
                                        x-model.number="item.quantity"
                                        min="1"
                                        step="1"
                                        required
                                        class="w-24 text-center rounded-md border-gray-300"
                                    >

                                    <p
                                        x-show="Number(item.quantity) > Number(item.available)"
                                        class="text-xs text-red-600 mt-1"
                                    >
                                        Insufficient stock
                                    </p>
                                </td>

                                <td
                                    class="px-6 py-4 text-center font-semibold"
                                    :class="remaining(item) < 0 ? 'text-red-600' : 'text-green-700'"
                                >
                                    <span x-text="remaining(item)"></span>

                                    <span
                                        class="text-xs font-normal"
                                        x-text="item.unit"
                                    ></span>
                                </td>

                                <td class="px-6 py-4 text-center">
                                    <button
                                        type="button"
                                        @click="removeItem(index)"
                                        class="text-red-600 hover:text-red-800 text-sm font-medium"
                                    >
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        </template>

                        <template x-if="items.length === 0">
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                    No products added. Search for a product above.
                                </td>
                            </tr>
                        </template>

                        </tbody>
                    </table>
                </div>

                <!-- Notes -->
                <div class="space-y-2">
                    <x-input-label for="notes" :value="__('Notes (Optional)')" />

                    <textarea
                        id="notes"
                        name="notes"
                        rows="3"
                        maxlength="5000"
                        placeholder="Additional information about today's usage..."
                        class="block w-full rounded-md border-gray-300"
                    >{{ old('notes') }}</textarea>
                </div>

                <!-- Submit -->
                <div class="flex justify-end items-center gap-4 border-t pt-4">

                    <x-secondary-button href="{{ route('usage.index') }}">
                        Cancel
                    </x-secondary-button>

                    <x-primary-button
                        ::disabled="!canSubmit || submitting"
                    >
                        <span x-text="submitting ? 'Processing...' : 'Confirm Usage'"></span>
                    </x-primary-button>

                </div>

            </form>

        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {

                Alpine.data('inventoryUsageForm', (initialItems) => ({

                    items: Array.isArray(initialItems)
                        ? initialItems.map(item => ({
                            product_id: item.product_id,
                            product_name: item.product_name || 'Product',
                            sku: item.sku || '',
                            available: Number(item.available) || 0,
                            quantity: Number(item.quantity) || 1,
                            unit: item.unit || ''
                        }))
                        : [],

                    submitting: false,
                    searchMessage: '',

                    remaining(item) {
                        return Number(item.available)
                            - (Number(item.quantity) || 0);
                    },

                    get canSubmit() {
                        return this.items.length > 0
                            && this.items.every(item =>
                                Number.isInteger(Number(item.quantity))
                                && Number(item.quantity) > 0
                                && Number(item.quantity) <= Number(item.available)
                            );
                    },

                    removeItem(index) {
                        this.items.splice(index, 1);
                    },

                    addProduct(product) {
                        const existing = this.items.find(
                            item => String(item.product_id) === String(product.value)
                        );

                        if (existing) {
                            existing.available = Number(product.quantity);
                            this.searchMessage = 'Product already added. Available stock refreshed.';
                            return;
                        }

                        this.items.push({
                            product_id: product.value,
                            product_name: product.name || product.text,
                            sku: product.sku,
                            available: Number(product.quantity),
                            quantity: 1,
                            unit: product.unit?.symbol
                                || product.unit?.name
                                || ''
                        });

                        this.searchMessage = '';
                    },

                    initProductSearch(element) {
                        if (!window.TomSelect) {
                            setTimeout(() => this.initProductSearch(element), 50);
                            return;
                        }

                        const form = this;

                        new window.TomSelect(element, {
                            placeholder: 'Search by product name or SKU...',
                            preload: 'focus',
                            valueField: 'value',
                            labelField: 'text',
                            searchField: ['text', 'sku'],
                            closeAfterSelect: false,

                            load(query, callback) {
                                fetch('{{ route('ajax.products.search') }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector(
                                            'meta[name="csrf-token"]'
                                        ).getAttribute('content')
                                    },
                                    body: JSON.stringify({
                                        q: query,
                                        context: 'usage'
                                    })
                                })
                                    .then(response => {
                                        if (!response.ok) {
                                            throw new Error('Product search failed.');
                                        }

                                        return response.json();
                                    })
                                    .then(products => {
                                        form.searchMessage = '';
                                        callback(products);
                                    })
                                    .catch(() => {
                                        form.searchMessage = 'Unable to search products. Please try again.';
                                        callback();
                                    });
                            },

                            onItemAdd(value) {
                                const product = this.options[value];

                                if (product) {
                                    form.addProduct(product);
                                }

                                this.clear(true);
                                this.focus();
                            }
                        });
                    }
                }));
            });
        </script>
    @endpush

</x-app-layout>
