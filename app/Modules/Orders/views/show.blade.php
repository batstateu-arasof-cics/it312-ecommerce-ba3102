@extends('layouts.app')

@section('title', $order->number())

@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <a href="{{ route('orders.index') }}" class="text-sm text-gray-600 hover:underline">&larr; My orders</a>
        <h1 class="text-2xl font-bold mt-1">{{ $order->number() }}</h1>
    </div>
    <span class="rounded-full bg-gray-200 px-3 py-1 text-sm capitalize">{{ $order->status }}</span>
</div>

<div class="grid md:grid-cols-3 gap-6">
    <div class="md:col-span-2 space-y-6">
        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-3">Items</h2>
            <div class="divide-y">
                @foreach ($order->items as $item)
                    <div class="py-3 flex justify-between gap-4">
                        <div>
                            <p class="font-medium">{{ $item->product_name }}</p>
                            <p class="text-sm text-gray-600">{{ $item->quantity }} × ₱{{ number_format($item->unit_price, 2) }}</p>
                        </div>
                        <p class="font-medium">₱{{ number_format($item->unit_price * $item->quantity, 2) }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Shipping address</h2>
            @if ($order->shipping_address)
                <p class="text-sm text-gray-700">{{ $order->shipping_address }}</p>
            @else
                <p class="text-sm text-gray-600">No shipping address recorded.</p>
            @endif
        </section>
    </div>

    <aside class="space-y-6">
        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-3">Order summary</h2>
            <div class="text-sm space-y-2">
                <p class="flex justify-between"><span>Subtotal</span><span>₱{{ number_format($order->subtotal, 2) }}</span></p>
                <p class="flex justify-between"><span>Discount</span><span>-₱{{ number_format($order->discount, 2) }}</span></p>
                <p class="flex justify-between"><span>Shipping</span><span>₱{{ number_format($order->shipping_fee, 2) }}</span></p>
                <p class="flex justify-between font-bold text-base border-t pt-2"><span>Total</span><span>₱{{ number_format($order->total, 2) }}</span></p>
            </div>
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Payment</h2>
            <p class="text-sm uppercase">{{ $order->payment_method }}</p>
            <p class="text-sm text-gray-600 mt-1">
                Status: <span class="capitalize">{{ $payment?->status ?? 'pending' }}</span>
            </p>
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Tracking</h2>
            @if ($tracking)
                <p class="text-sm">Courier: {{ $tracking->courier }}</p>
                <p class="text-sm">Tracking: {{ $tracking->tracking_number ?? 'Not assigned' }}</p>
                <p class="text-sm text-gray-600 capitalize">Status: {{ $tracking->status }}</p>
            @else
                <p class="text-sm text-gray-600">No tracking information yet.</p>
            @endif
        </section>
    </aside>
</div>
@endsection
