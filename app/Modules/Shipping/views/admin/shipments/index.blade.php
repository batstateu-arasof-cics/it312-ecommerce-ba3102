@extends('layouts.app')

@section('title', 'Shipments')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold">Shipments</h1>
        <p class="mt-1 text-sm text-gray-600">Record courier details, mark dispatched orders, and confirm delivery.</p>
    </div>
    <a href="{{ route('admin.shipping-rates.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Manage shipping rates</a>
</div>

<section aria-labelledby="shipments-heading" class="rounded-lg border border-gray-200 bg-white">
    <h2 id="shipments-heading" class="sr-only">Shipment records</h2>
    @if ($shipments->isEmpty())
        <p class="p-6 text-sm text-gray-600">No shipments have been created yet.</p>
    @else
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Shipments table">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Shipment status and delivery actions</caption>
                <thead class="border-b border-gray-200 bg-gray-50 text-gray-700">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Order</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Customer</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Courier and tracking</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($shipments as $shipment)
                        <tr>
                            <th scope="row" id="shipment-{{ $shipment->id }}-order" class="whitespace-nowrap px-4 py-3 font-medium">{{ $shipment->order->number() }}</th>
                            <td class="px-4 py-3">{{ $shipment->order->user->name }}</td>
                            <td class="px-4 py-3">
                                <span class="capitalize">{{ $shipment->status }}</span>
                                @if ($shipment->delivered_at)
                                    <span class="block text-xs text-gray-600">{{ $shipment->delivered_at->format('M d, Y H:i') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($shipment->courier && $shipment->tracking_number)
                                    <span class="block">{{ $shipment->courier }}</span>
                                    <span class="text-gray-600">{{ $shipment->tracking_number }}</span>
                                @else
                                    <span class="text-gray-600">Not entered</span>
                                @endif
                            </td>
                            <td class="min-w-64 px-4 py-3">
                                @if ($shipment->status === 'preparing')
                                    <form method="POST" action="{{ route('admin.shipments.ship', $shipment) }}" aria-labelledby="shipment-{{ $shipment->id }}-order" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label for="courier-{{ $shipment->id }}" class="mb-1 block text-xs font-medium">Courier</label>
                                            <input id="courier-{{ $shipment->id }}" name="courier" type="text" maxlength="255" required class="min-h-10 w-full rounded-md border border-gray-400 px-3 py-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                        </div>
                                        <div>
                                            <label for="tracking-{{ $shipment->id }}" class="mb-1 block text-xs font-medium">Tracking number</label>
                                            <input id="tracking-{{ $shipment->id }}" name="tracking_number" type="text" maxlength="255" required class="min-h-10 w-full rounded-md border border-gray-400 px-3 py-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                        </div>
                                        <button type="submit" class="min-h-10 rounded-md bg-blue-700 px-3 py-2 font-medium text-white hover:bg-blue-800 active:bg-blue-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Mark as shipped</button>
                                    </form>
                                @elseif ($shipment->status === 'shipped')
                                    <form method="POST" action="{{ route('admin.shipments.deliver', $shipment) }}" aria-labelledby="shipment-{{ $shipment->id }}-order">
                                        @csrf
                                        <button type="submit" class="min-h-10 rounded-md bg-blue-700 px-3 py-2 font-medium text-white hover:bg-blue-800 active:bg-blue-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Mark as delivered</button>
                                    </form>
                                @else
                                    <span class="text-sm text-gray-600">Complete</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-200 px-4 py-3">{{ $shipments->links() }}</div>
    @endif
</section>
@endsection
