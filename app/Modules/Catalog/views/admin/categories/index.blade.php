@extends('layouts.app')

@section('title', 'Manage categories')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Categories</h1>
    <div class="flex gap-4 items-center text-sm">
        @if (\Illuminate\Support\Facades\Route::has('admin.products.index'))
            <a href="{{ route('admin.products.index') }}" class="underline">Manage products</a>
        @endif
        <a href="{{ route('admin.categories.create') }}" class="bg-gray-900 text-white rounded px-4 py-2">New category</a>
    </div>
</div>

<div class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-left text-gray-500 border-b">
            <tr>
                <th class="p-3">Name</th>
                <th class="p-3">Slug</th>
                <th class="p-3">Parent</th>
                <th class="p-3">Products</th>
                <th class="p-3"></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($categories as $category)
                <tr class="border-b last:border-0">
                    <td class="p-3 font-medium">{{ $category->name }}</td>
                    <td class="p-3 text-gray-500">{{ $category->slug }}</td>
                    <td class="p-3">{{ $category->parent?->name ?? '-' }}</td>
                    <td class="p-3">{{ $category->products_count }}</td>
                    <td class="p-3 text-right whitespace-nowrap">
                        <a href="{{ route('admin.categories.edit', $category) }}" class="underline mr-3">Edit</a>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline"
                              onsubmit="return confirm('Delete this category?')">
                            @csrf
                            @method('DELETE')
                            <button class="underline text-red-700">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-6 text-center text-gray-500">No categories yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
