@extends('layouts.app')

@php $editing = $product->exists; @endphp

@section('title', $editing ? 'Edit product' : 'New product')

@section('content')
<h1 class="text-2xl font-bold mb-6">{{ $editing ? 'Edit product' : 'New product' }}</h1>

<form method="POST"
      action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}"
      enctype="multipart/form-data"
      class="bg-white rounded shadow p-6 max-w-2xl space-y-4">
    @csrf
    @if ($editing) @method('PUT') @endif

    <label class="block">
        <span class="text-sm text-gray-600">Name</span>
        <input name="name" value="{{ old('name', $product->name) }}" required class="w-full border rounded px-3 py-2">
        <span class="text-xs text-gray-400">The URL slug is made from the name automatically.</span>
    </label>

    <label class="block">
        <span class="text-sm text-gray-600">Category</span>
        <select name="category_id" required class="w-full border rounded px-3 py-2">
            <option value="">Choose a category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </label>

    <label class="block">
        <span class="text-sm text-gray-600">Description</span>
        <textarea name="description" rows="4" class="w-full border rounded px-3 py-2">{{ old('description', $product->description) }}</textarea>
    </label>

    <div class="grid grid-cols-2 gap-4">
        <label class="block">
            <span class="text-sm text-gray-600">Price (₱)</span>
            <input type="number" name="price" step="0.01" min="0.01" value="{{ old('price', $product->price) }}" required class="w-full border rounded px-3 py-2">
        </label>

        @if ($editing)
            <div>
                <span class="text-sm text-gray-600">Stock</span>
                <p class="py-2">{{ $product->stock }} <span class="text-xs text-gray-400">(changed by Inventory only)</span></p>
            </div>
        @else
            <label class="block">
                <span class="text-sm text-gray-600">Starting stock</span>
                <input type="number" name="stock" min="0" value="{{ old('stock', $product->stock) }}" required class="w-full border rounded px-3 py-2">
            </label>
        @endif
    </div>

    <div>
        <span class="text-sm text-gray-600">Image (jpg, png or webp, max 2 MB)</span>
        @if ($editing && $product->image)
            <img src="{{ $product->imageUrl() }}" alt="" class="w-32 h-32 object-cover rounded my-2">
        @endif
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm">
    </div>

    <label class="flex items-center gap-2">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $product->is_active))>
        <span class="text-sm">Active (visible in the shop)</span>
    </label>

    <div class="flex gap-3">
        <button class="bg-gray-900 text-white rounded px-4 py-2">{{ $editing ? 'Save changes' : 'Create product' }}</button>
        <a href="{{ route('admin.products.index') }}" class="px-4 py-2 underline">Cancel</a>
    </div>
</form>
@endsection
