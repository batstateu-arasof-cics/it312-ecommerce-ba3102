@extends('layouts.app')

@section('title', 'Admin orders')

@section('content')
<h1 class="text-2xl font-bold mb-6">Orders</h1>

<form method="GET" action="{{ route('admin.orders.index') }}" class="mb-4">
    <label class="text-sm">
        Status
        <select name="status" class="border rounded px-3 py-2 ml-2" onchange="this.form.submit()">
            <option value="">All</option>
            @foreach (\App\Modules\Orders\Models\Order::STATUSES as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
    </label>
</form>

<table class="w-full bg-white rounded shadow text-sm">
    <thead class="text-left border-b">
        <tr>
            <th class="p-3">Order</th>
            <th class="p-3">Customer</th>
            <th class="p-3">Date</th>
            <th class="p-3">Total</th>
            <th class="p-3">Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($orders as $order)
            <tr class="border-b">
                <td class="p-3 font-medium">{{ $order->number() }}</td>
                <td class="p-3">{{ $order->user->name }}</td>
                <td class="p-3">{{ $order->created_at->format('M d, Y') }}</td>
                <td class="p-3">₱{{ number_format($order->total, 2) }}</td>
                <td class="p-3">
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="border rounded px-2 py-1">
                            @foreach (\App\Modules\Orders\Models\Order::STATUSES as $status)
                                <option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                        <button class="border rounded px-2 py-1">Update</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
<div class="mt-6">{{ $orders->links() }}</div>
@endsection
