@extends('layouts.app')

@section('title', 'Payment successful')

@section('content')
<section class="max-w-xl mx-auto bg-white rounded-lg shadow p-6">
    <h1 class="text-2xl font-bold mb-4">Payment successful</h1>
    <dl class="space-y-2">
        <div>
            <dt class="font-semibold inline">Order number:</dt>
            <dd class="inline">{{ $payment->order->number() }}</dd>
        </div>
        <div>
            <dt class="font-semibold inline">Payment status:</dt>
            <dd class="inline capitalize">{{ $payment->status }}</dd>
        </div>
    </dl>

    @if ($payment->status === 'pending')
        <p class="mt-4 rounded bg-amber-100 text-amber-900 px-4 py-3">
            Payment confirmation is pending. Your order status will update once it is confirmed.
        </p>
    @endif

    <a href="{{ route('orders.index') }}" class="inline-block mt-6 text-blue-700 underline">Back to my orders</a>
</section>
@endsection
