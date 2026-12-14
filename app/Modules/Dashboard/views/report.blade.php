@extends('layouts.app')

@section('title', 'Sales report')

@section('content')
    <h1 class="text-2xl font-bold mb-6">Sales report</h1>

    <form method="GET" action="{{ route('admin.reports.sales') }}" class="bg-white rounded shadow p-4 mb-6 flex flex-wrap gap-4 items-end">
        <div>
            <label class="block text-sm text-gray-600" for="from">From</label>
            <input type="date" id="from" name="from" value="{{ $from }}" class="border rounded px-2 py-1">
        </div>

        <div>
            <label class="block text-sm text-gray-600" for="to">To</label>
            <input type="date" id="to" name="to" value="{{ $to }}" class="border rounded px-2 py-1">
        </div>

        <button type="submit" class="bg-gray-800 text-white rounded px-4 py-2">Show report</button>
        <a href="{{ route('admin.reports.export', request()->only(['from', 'to'])) }}" class="border border-gray-800 text-gray-800 rounded px-4 py-2">
            Download CSV
        </a>
        <a href="{{ route('admin.reports.sales') }}" class="text-sm text-gray-600 underline">Clear</a>
    </form>

    <p class="text-sm text-gray-600 mb-4">
        Showing:
        {{ $from ?: 'the beginning' }} to {{ $to ?: 'today' }}
    </p>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded shadow p-4">
            <p class="text-sm text-gray-600">Total sales</p>
            <p class="text-2xl font-bold">₱{{ number_format($summary['total_sales'], 2) }}</p>
        </div>

        <div class="bg-white rounded shadow p-4">
            <p class="text-sm text-gray-600">Orders</p>
            <p class="text-2xl font-bold">{{ $summary['order_count'] }}</p>
        </div>

        <div class="bg-white rounded shadow p-4">
            <p class="text-sm text-gray-600">Average order</p>
            <p class="text-2xl font-bold">₱{{ number_format($summary['average_order_value'], 2) }}</p>
        </div>
    </div>

    <div class="grid md:grid-cols-2 gap-4">
        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Orders by status</h2>
            @forelse ($summary['orders_by_status'] as $status => $total)
                <p class="text-sm">{{ ucfirst($status) }}: {{ $total }}</p>
            @empty
                <p class="text-sm text-gray-500">No orders in this period.</p>
            @endforelse
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Top products</h2>
            @forelse ($summary['top_products'] as $product)
                <p class="text-sm">{{ $product->product_name }} — {{ $product->qty_sold }} sold</p>
            @empty
                <p class="text-sm text-gray-500">No sales in this period.</p>
            @endforelse
        </section>
    </div>

    <p class="mt-6"><a href="{{ route('admin.dashboard') }}" class="text-sm underline">Back to dashboard</a></p>
@endsection