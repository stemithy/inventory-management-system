
<x-app-layout title="Receiving">
    <x-slot name="header">
        <div class="flex justify-between items-center">

            <h2 class="font-semibold text-xl text-foreground leading-tight">
                {{ __('Receiving') }}
            </h2>

            <div class="flex items-center gap-3">

                <x-secondary-button
                    href="{{ route('purchases.create', ['mode' => 'order']) }}"
                >
                    <x-heroicon-o-shopping-cart class="w-4 h-4 mr-2" />
                    {{ __('New Order') }}
                </x-secondary-button>

                <x-primary-button
                    x-data
                    x-on:click="window.location.href = '{{ route('purchases.create') }}'"
                >
                    <x-heroicon-o-plus class="w-4 h-4 mr-2" />
                    {{ __('New Receipt') }}
                </x-primary-button>

            </div>

        </div>
    </x-slot>

    <div class="py-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <livewire:purchases.purchase-table />
        </div>
    </div>

    <livewire:components.delete-modal />
</x-app-layout>
