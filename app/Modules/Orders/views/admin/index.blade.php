@extends('layouts.app')

@section('title', 'Orders')

@section('content')
<h1 class="text-2xl font-bold mb-6">Orders</h1>

@if ($orders->isEmpty())
    <p class="text-sm text-gray-500">No orders yet.</p>
@else
    <table class="w-full bg-white rounded shadow text-sm">
        <thead class="text-left border-b">
            <tr>
                <th class="p-3">Order</th>
                <th class="p-3">Date</th>
                <th class="p-3">Customer</th>
                <th class="p-3">Payment</th>
                <th class="p-3 text-right">Total</th>
                <th class="p-3">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $order)
                <tr class="border-b">
                    <td class="p-3 font-medium">{{ $order->number() }}</td>
                    <td class="p-3">{{ $order->created_at->format('M d, Y') }}</td>
                    <td class="p-3">
                        <div>{{ $order->user?->name ?? 'Unknown' }}</div>
                        <div class="text-xs text-gray-500">{{ $order->user?->email }}</div>
                    </td>
                    <td class="p-3 uppercase">{{ $order->payment_method }}</td>
                    <td class="p-3 text-right">₱{{ number_format($order->total, 2) }}</td>
                    <td class="p-3">
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="border rounded px-2 py-1 text-sm capitalize">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected($order->status === $status)>
                                        {{ ucfirst($status) }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="bg-gray-900 text-white rounded px-3 py-1 text-sm">Update</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="mt-6">{{ $orders->links() }}</div>
@endif
@endsection
