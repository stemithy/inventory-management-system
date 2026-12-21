
<x-app-layout title="Usage">
    <x-slot name="header">
        <div class="flex justify-between items-center">

            <h2 class="font-semibold text-xl text-foreground leading-tight">
                Usage
            </h2>

            <x-primary-button
                x-data
                x-on:click="window.location.href = '{{ route('usage.create') }}'"
            >
                <x-heroicon-o-plus class="w-4 h-4 mr-2" />
                Record Usage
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

            <div class="bg-white rounded-lg shadow border border-gray-200 overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                            Record
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                            Usage Date
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                            Recorded By
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                            Products Used
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                            Notes
                        </th>
                    </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">

                    @forelse ($usages as $usage)
                        <tr class="hover:bg-gray-50">

                            <td class="px-6 py-4 text-sm font-medium text-gray-900">
                                #{{ $usage->id }}
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-700 whitespace-nowrap">
                                {{ $usage->usage_date->format('m/d/Y') }}
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-700">
                                {{ $usage->creator?->name ?? 'Unknown' }}
                            </td>

                            <td class="px-6 py-4 text-sm">
                                <div class="space-y-2">

                                    @foreach ($usage->items as $item)
                                        <div class="flex items-center gap-2">

                                                <span class="font-medium text-orange-700">
                                                    -{{ $item->quantity }}
                                                </span>

                                            <span class="text-gray-700">
                                                    {{ $item->product?->name ?? 'Unknown product' }}
                                                </span>

                                            <span class="text-xs text-gray-500">
                                                    {{ $item->product?->unit?->symbol
                                                        ?? $item->product?->unit?->name
                                                        ?? '' }}
                                                </span>

                                        </div>
                                    @endforeach

                                </div>
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-600 whitespace-pre-wrap">
                                {{ $usage->notes ?: '—' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">

                                <p class="font-medium">
                                    No usage records found.
                                </p>

                                <p class="mt-1 text-sm">
                                    Select Record Usage to create your first entry.
                                </p>

                            </td>
                        </tr>

                    @endforelse

                    </tbody>

                </table>

            </div>

            {{ $usages->links() }}

        </div>
    </div>

</x-app-layout>
