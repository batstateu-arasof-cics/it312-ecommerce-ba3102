@extends('layouts.app')

@section('title', 'Manage shipments')

@section('content')
<h1 class="text-2xl font-bold mb-6">Manage shipments</h1>

@if ($shipments->isEmpty())
    <p>No shipments yet.</p>
@else
    <div class="space-y-4">
        @foreach ($shipments as $shipment)
            <section class="bg-white rounded shadow p-5">
                <div class="flex flex-wrap justify-between gap-2 mb-4">
                    <div>
                        <h2 class="font-semibold">{{ $shipment->order->number() }}</h2>
                        <p class="text-sm text-gray-600">{{ $shipment->order->user->name }}</p>
                    </div>
                    <div class="text-sm">
                        <p>Shipment: <span class="capitalize">{{ $shipment->status }}</span></p>
                        <p>Order: <span class="capitalize">{{ $shipment->order->status }}</span></p>
                    </div>
                </div>

                @if ($shipment->order->status === \App\Modules\Orders\Models\Order::CANCELLED)
                    <p class="text-sm text-red-700">This order was cancelled and cannot be shipped.</p>
                @elseif ($shipment->status === 'preparing')
                    <form method="POST" action="{{ route('admin.shipments.ship', $shipment) }}" class="grid md:grid-cols-3 gap-3">
                        @csrf
                        <label class="text-sm">
                            Courier
                            <input name="courier" required maxlength="255" class="block w-full border rounded px-3 py-2" value="{{ old('courier') }}">
                        </label>
                        <label class="text-sm">
                            Tracking number
                            <input name="tracking_number" required maxlength="255" class="block w-full border rounded px-3 py-2" value="{{ old('tracking_number') }}">
                        </label>
                        <button class="self-end rounded bg-blue-700 text-white px-4 py-2">Mark shipped</button>
                    </form>
                @else
                    <p class="text-sm">Courier: {{ $shipment->courier }} · Tracking: {{ $shipment->tracking_number }}</p>
                @endif
            </section>
        @endforeach
    </div>
    <div class="mt-6">{{ $shipments->links() }}</div>
@endif
@endsection
