@extends('layouts.app')

@section('title', $order->number())

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">{{ $order->number() }}</h1>
    <span class="capitalize">{{ $order->status }}</span>
</div>

<div class="grid md:grid-cols-3 gap-6">
    <section class="md:col-span-2 bg-white rounded shadow p-4">
        <h2 class="font-semibold mb-3">Items</h2>
        <table class="w-full text-sm">
            <tbody>
                @foreach ($order->items as $item)
                    <tr class="border-t">
                        <td class="py-3">{{ $item->product_name }}</td>
                        <td class="py-3">× {{ $item->quantity }}</td>
                        <td class="py-3 text-right">₱{{ number_format($item->unit_price * $item->quantity, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4 border-t pt-4 text-sm space-y-1">
            <p class="flex justify-between"><span>Subtotal</span><span>₱{{ number_format($order->subtotal, 2) }}</span></p>
            <p class="flex justify-between"><span>Discount</span><span>₱{{ number_format($order->discount, 2) }}</span></p>
            <p class="flex justify-between"><span>Shipping</span><span>₱{{ number_format($order->shipping_fee, 2) }}</span></p>
            <p class="flex justify-between font-bold text-base"><span>Total</span><span>₱{{ number_format($order->total, 2) }}</span></p>
        </div>
    </section>

    <aside class="space-y-6">
        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Shipping address</h2>
            <p class="text-sm">{{ $order->shipping_address ?? 'No address recorded.' }}</p>
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Payment</h2>
            <p class="text-sm">Method: {{ strtoupper($order->payment_method) }}</p>
            <p class="text-sm">Status: {{ ucfirst($payment->status ?? 'pending') }}</p>
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Tracking</h2>
            @if ($tracking)
                <p class="text-sm">Courier: {{ $tracking->courier ?? 'Not assigned' }}</p>
                <p class="text-sm">Tracking: {{ $tracking->tracking_number ?? 'Pending' }}</p>
                <p class="text-sm">Status: {{ ucfirst($tracking->status) }}</p>
            @else
                <p class="text-sm text-gray-600">No shipment created yet.</p>
            @endif
        </section>

        @if ($order->canTransitionTo(\App\Modules\Orders\Models\Order::CANCELLED))
            <form method="POST" action="{{ route('orders.cancel', $order) }}">
                @csrf
                <button class="w-full bg-white border border-red-600 text-red-600 rounded py-2">Cancel order</button>
            </form>
        @endif
    </aside>
</div>
@endsection
