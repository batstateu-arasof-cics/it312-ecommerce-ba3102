@extends('layouts.app')

@section('title', 'Shipping rates')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold">Shipping rates</h1>
        <p class="mt-1 text-sm text-gray-600">Manage delivery fees by province or region.</p>
    </div>
    <div class="flex flex-wrap gap-3">
        <a href="{{ route('admin.shipments.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Shipments</a>
        <a href="{{ route('admin.shipping-rates.create') }}" class="rounded-md bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800 active:bg-blue-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Add shipping rate</a>
    </div>
</div>

<section aria-labelledby="shipping-rates-heading" class="rounded-lg border border-gray-200 bg-white">
    <h2 id="shipping-rates-heading" class="sr-only">Configured shipping rates</h2>
    @if ($rates->isEmpty())
        <p class="p-6 text-sm text-gray-600">No shipping rates yet. Add a province or region rate to get started.</p>
    @else
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Shipping rates table">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Shipping rates by province or region</caption>
                <thead class="border-b border-gray-200 bg-gray-50 text-gray-700">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Province</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Region</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Fee</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($rates as $rate)
                        <tr>
                            <td class="px-4 py-3">{{ $rate->province ?: '—' }}</td>
                            <td class="px-4 py-3">{{ $rate->region ?: '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">₱{{ number_format((float) $rate->fee, 2) }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    <a href="{{ route('admin.shipping-rates.edit', $rate) }}" class="font-medium text-blue-800 underline underline-offset-2 hover:text-blue-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Edit</a>
                                    <form method="POST" action="{{ route('admin.shipping-rates.destroy', $rate) }}" aria-labelledby="rate-{{ $rate->id }}-delete-label">
                                        @csrf
                                        @method('DELETE')
                                        <span id="rate-{{ $rate->id }}-delete-label" class="sr-only">Delete rate for {{ $rate->province ?: $rate->region }}</span>
                                        <button type="submit" class="min-h-10 rounded-md border border-red-300 px-3 py-2 font-medium text-red-800 hover:bg-red-50 active:bg-red-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-200 px-4 py-3">{{ $rates->links() }}</div>
    @endif
</section>
@endsection
