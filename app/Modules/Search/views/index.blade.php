@extends('layouts.app')

@section('title', 'Search')

@section('content')
@php
    // After a failed validation the old input wins; otherwise show the current filters.
    $value = fn (string $key, $default = '') => old($key, $key === 'q' ? $query : ($filters[$key] ?? $default));
    $selectedCategory = (string) $value('category_id');
    $selectedSort = (string) $value('sort', 'newest');
@endphp

<form method="GET" action="{{ route('search.index') }}" class="bg-white rounded shadow p-4 mb-6 space-y-3">
    <div class="flex gap-2">
        <input name="q" value="{{ $value('q') }}" placeholder="Search products" class="flex-1 border rounded px-3 py-2">
        <button class="bg-gray-900 text-white rounded px-4">Search</button>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-sm">
        <label class="block">
            <span class="text-gray-500">Category</span>
            <select name="category_id" class="w-full border rounded px-2 py-2">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($selectedCategory === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="text-gray-500">Min price (₱)</span>
            <input type="number" name="min_price" min="0" step="0.01" value="{{ $value('min_price') }}" class="w-full border rounded px-2 py-2">
        </label>

        <label class="block">
            <span class="text-gray-500">Max price (₱)</span>
            <input type="number" name="max_price" min="0" step="0.01" value="{{ $value('max_price') }}" class="w-full border rounded px-2 py-2">
        </label>

        <label class="block">
            <span class="text-gray-500">Sort by</span>
            <select name="sort" class="w-full border rounded px-2 py-2">
                @foreach ($sorts as $key => $label)
                    <option value="{{ $key }}" @selected($selectedSort === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        {{-- TODO (Search team, Stretch): rating filter input --}}

        <div class="flex items-end">
            <a href="{{ route('search.index') }}" class="text-gray-500 underline py-2">Clear filters</a>
        </div>
    </div>
</form>

<p class="text-sm text-gray-500 mb-4">{{ $products->total() }} result(s){{ $query !== '' ? ' for "'.$query.'"' : '' }}</p>

<div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    @forelse ($products as $product)
        <a href="{{ route('catalog.show', $product) }}" class="bg-white rounded shadow hover:shadow-md block p-3">
            <p class="text-xs text-gray-500">{{ $product->category->name }}</p>
            <p class="font-medium">{{ $product->name }}</p>
            <p class="font-bold">₱{{ number_format($product->price, 2) }}</p>
        </a>
    @empty
        <p class="col-span-full text-gray-500">No products match your search.</p>
    @endforelse
</div>
<div class="mt-6">{{ $products->links() }}</div>
@endsection
