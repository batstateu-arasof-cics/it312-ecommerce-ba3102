@extends('layouts.app')

@section('title', 'Stock levels')

@section('content')
<h1 class="text-2xl font-bold mb-6">Stock levels</h1>

<div class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-left text-gray-500 border-b">
            <tr>
                <th class="p-3">Product</th>
                <th class="p-3">Stock</th>
                <th class="p-3">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($products as $product)
                <tr class="border-b last:border-0">
                    <td class="p-3">{{ $product->name }}</td>
                    <td class="p-3">{{ $product->stock }}</td>
                    <td class="p-3">
                        @if ($product->stock <= $threshold)
                            <span class="text-red-700 font-semibold">Low stock</span>
                        @else
                            <span class="text-green-700">OK</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection