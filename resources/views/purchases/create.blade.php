
@php
    $isOrder = old(
        'submission_action',
        request()->query('mode') === 'order' ? 'order' : 'receive'
    ) === 'order';
@endphp

<x-app-layout :title="$isOrder ? 'New Order' : 'Receive Inventory'">

    <x-slot name="header">
        <div class="flex justify-between items-center">

            <h2 class="font-semibold text-xl text-foreground leading-tight">
                {{ $isOrder ? __('New Order') : __('Receive Inventory') }}
            </h2>

            <x-secondary-button href="{{ route('purchases.index') }}">
                &larr; {{ __('Back to List') }}
            </x-secondary-button>

        </div>
    </x-slot>

    <div class="py-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">


            @if ($isOrder)
                <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700">
                    Recording an order will not increase available inventory.
                    Stock quantities will update when the order is received.
                </div>
            @else
                <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700">
                    <p class="font-semibold mb-1">
                        Step 1 of 2 — Purchase Details
                    </p>

                    <p>
                        Enter the supplier, products, quantities and pricing.
                        You will confirm the physical delivery and attach
                        packing slips on the next page.
                    </p>

                    <p class="mt-2 font-medium">
                        Inventory will not increase until the delivery
                        is confirmed.
                    </p>
                </div>
            @endif

            <form
                action="{{ route('purchases.store') }}"
                method="POST"
                enctype="multipart/form-data"
                x-data="purchaseForm({
                    items: {{ Js::from(old('items', [])) }},
                    supplier_id: {{ Js::from(old('supplier_id')) }},
                    status: {{ Js::from(old('status', 'draft')) }},
                    errors: {{ Js::from($errors->any() ? $errors->toArray() : []) }}
                })"
                @submit.prevent="submitForm"
            >
                @csrf

                <input
                    type="hidden"
                    name="submission_token"
                    value="{{ old('submission_token', $submissionToken) }}"
                >
                <input
                    type="hidden"
                    name="submission_action"
                    value="{{ $isOrder ? 'order' : 'receive' }}"
                >

                @include('purchases.form')

            </form>

        </div>
    </div>

</x-app-layout>
