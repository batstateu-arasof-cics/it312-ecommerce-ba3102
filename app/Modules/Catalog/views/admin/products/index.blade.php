@extends('layouts.app')

@section('title', 'Manage products')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Products</h1>
    <div class="flex gap-4 items-center text-sm">
        @if (\Illuminate\Support\Facades\Route::has('admin.categories.index'))
            <a href="{{ route('admin.categories.index') }}" class="underline">Manage categories</a>
        @endif
        <a href="{{ route('admin.products.create') }}" class="bg-gray-900 text-white rounded px-4 py-2">New product</a>
    </div>
</div>

<div class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-left text-gray-500 border-b">
            <tr>
                <th class="p-3">Product</th>
                <th class="p-3">Category</th>
                <th class="p-3">Price</th>
                <th class="p-3">Stock</th>
                <th class="p-3">Status</th>
                <th class="p-3"></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr class="border-b last:border-0">
                    <td class="p-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ $product->imageUrl() }}" alt="" class="w-12 h-12 object-cover rounded">
                            <span class="font-medium">{{ $product->name }}</span>
                        </div>
                    </td>
                    <td class="p-3">{{ $product->category->name }}</td>
                    <td class="p-3">₱{{ number_format($product->price, 2) }}</td>
                    <td class="p-3">{{ $product->stock }}</td>
                    <td class="p-3">
                        @if ($product->is_active)
                            <span class="text-green-700">Active</span>
                        @else
                            <span class="text-red-700">Inactive</span>
                        @endif
                    </td>
                    <td class="p-3 text-right whitespace-nowrap">
                        <a href="{{ route('admin.products.edit', $product) }}" class="underline mr-3">Edit</a>
                        <form method="POST" action="{{ route('admin.products.toggle', $product) }}" class="inline">
                            @csrf
                            @method('PATCH')
                            <button class="underline">{{ $product->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-6 text-center text-gray-500">No products yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $products->links() }}</div>
@endsection
