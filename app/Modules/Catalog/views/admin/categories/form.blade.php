@extends('layouts.app')

@php $editing = $category->exists; @endphp

@section('title', $editing ? 'Edit category' : 'New category')

@section('content')
<h1 class="text-2xl font-bold mb-6">{{ $editing ? 'Edit category' : 'New category' }}</h1>

<form method="POST"
      action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
      class="bg-white rounded shadow p-6 max-w-lg space-y-4">
    @csrf
    @if ($editing) @method('PUT') @endif

    <label class="block">
        <span class="text-sm text-gray-600">Name</span>
        <input name="name" value="{{ old('name', $category->name) }}" required class="w-full border rounded px-3 py-2">
    </label>

    <label class="block">
        <span class="text-sm text-gray-600">Parent category (optional)</span>
        <select name="parent_id" class="w-full border rounded px-3 py-2">
            <option value="">None</option>
            @foreach ($parents as $parent)
                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
            @endforeach
        </select>
    </label>

    <div class="flex gap-3">
        <button class="bg-gray-900 text-white rounded px-4 py-2">{{ $editing ? 'Save changes' : 'Create category' }}</button>
        <a href="{{ route('admin.categories.index') }}" class="px-4 py-2 underline">Cancel</a>
    </div>
</form>
@endsection
