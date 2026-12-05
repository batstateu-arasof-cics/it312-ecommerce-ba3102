@extends('layouts.app')

@section('title', 'Track order')

@section('content')
<h1 class="text-2xl font-bold mb-6">Track {{ $order->number() }}</h1>

<section class="bg-white rounded shadow p-6 space-y-3">
    <p>Order status: <span class="capitalize">{{ $order->status }}</span></p>

    @if ($shipment)
        <p>Shipment status: <span class="capitalize">{{ $shipment->status }}</span></p>
        @if ($shipment->courier)
            <p>Courier: {{ $shipment->courier }}</p>
        @endif
        @if ($shipment->tracking_number)
            <p>Tracking number: <strong>{{ $shipment->tracking_number }}</strong></p>
        @else
            <p>Your shipment is being prepared. Tracking details will appear here once it ships.</p>
        @endif
        @if ($shipment->shipped_at)
            <p>Shipped at: {{ $shipment->shipped_at->format('M d, Y g:i A') }}</p>
        @endif
    @else
        <p>A shipment record has not been created yet. Please check back later.</p>
    @endif

    <a class="text-blue-700 underline" href="{{ route('orders.index') }}">Back to my orders</a>
</section>
@endsection
