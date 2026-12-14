@extends('layouts.app')

@section('title', 'Edit shipping rate')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.shipping-rates.index') }}" class="text-sm font-medium text-blue-800 underline underline-offset-2 hover:text-blue-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Back to shipping rates</a>
    <h1 class="mt-3 text-2xl font-bold">Edit shipping rate</h1>
</div>

<form method="POST" action="{{ route('admin.shipping-rates.update', $shippingRate) }}" aria-labelledby="rate-form-heading" class="max-w-2xl rounded-lg border border-gray-200 bg-white p-6">
    @csrf
    @method('PUT')
    <fieldset class="space-y-5">
        <legend id="rate-form-heading" class="mb-4 text-lg font-semibold">Rate details</legend>
        <p id="rate-location-help" class="text-sm text-gray-600">Enter a province, a region, or both. At least one is required.</p>
        <div>
            <label for="province" class="mb-1 block text-sm font-medium">Province</label>
            <input id="province" name="province" type="text" maxlength="255" value="{{ old('province', $shippingRate->province) }}" aria-describedby="rate-location-help" class="min-h-12 w-full rounded-md border border-gray-400 px-3 py-2 text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
        </div>
        <div>
            <label for="region" class="mb-1 block text-sm font-medium">Region</label>
            <input id="region" name="region" type="text" maxlength="255" value="{{ old('region', $shippingRate->region) }}" aria-describedby="rate-location-help" class="min-h-12 w-full rounded-md border border-gray-400 px-3 py-2 text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
        </div>
        <div>
            <label for="fee" class="mb-1 block text-sm font-medium">Fee (₱)</label>
            <input id="fee" name="fee" type="number" min="0" max="99999999.99" step="0.01" value="{{ old('fee', $shippingRate->fee) }}" required class="min-h-12 w-full rounded-md border border-gray-400 px-3 py-2 text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
        </div>
    </fieldset>
    <div class="mt-6 flex flex-wrap gap-3">
        <button type="submit" class="min-h-12 rounded-md bg-blue-700 px-5 py-2 font-medium text-white hover:bg-blue-800 active:bg-blue-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Save changes</button>
        <a href="{{ route('admin.shipping-rates.index') }}" class="inline-flex min-h-12 items-center rounded-md border border-gray-300 px-5 py-2 font-medium hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Cancel</a>
    </div>
</form>
@endsection
