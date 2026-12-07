@extends('layouts.app')

@section('title', 'Wishlist')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Your wishlist</h1>
    <a href="{{ route('catalog.index') }}" class="text-sm underline">Continue shopping</a>
</div>

@if ($items->isEmpty())
    <p>Your wishlist is empty. <a href="{{ route('catalog.index') }}" class="underline">Browse products</a></p>
@else
    <div class="grid grid-cols-2 md:grid-cols-3 gap-6">
        @foreach ($items as $item)
            @php($product = $item->product)
            <div class="bg-white rounded shadow flex flex-col">
                <a href="{{ route('catalog.show', $product) }}">
                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-full h-40 object-cover rounded-t">
                </a>
                <div class="p-3 flex flex-col flex-1">
                    <p class="text-xs text-gray-500">{{ $product->category?->name }}</p>
                    <a href="{{ route('catalog.show', $product) }}" class="font-medium hover:underline">{{ $product->name }}</a>
                    <p class="font-bold">₱{{ number_format($product->price, 2) }}</p>
                    <p class="text-xs text-gray-500 mb-3">{{ $product->stock > 0 ? $product->stock.' in stock' : 'Out of stock' }}</p>

                    <div class="mt-auto flex items-center gap-3">
                        <form method="POST" action="{{ route('wishlist.move', $item) }}">
                            @csrf
                            <button class="bg-gray-900 text-white text-sm rounded px-3 py-2" @disabled($product->stock < 1 || ! $product->is_active)>Move to cart</button>
                        </form>
                        <form method="POST" action="{{ route('wishlist.remove', $item) }}">
                            @csrf
                            @method('DELETE')
                            <button class="text-sm text-red-600 underline">Remove</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
