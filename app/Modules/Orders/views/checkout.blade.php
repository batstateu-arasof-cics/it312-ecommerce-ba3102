@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
<h1 class="text-2xl font-bold mb-6">Checkout</h1>

<form method="POST" action="{{ route('checkout.store') }}" class="grid md:grid-cols-3 gap-8">
    @csrf
    <div class="md:col-span-2 space-y-6">
        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Shipping address</h2>
            <div class="grid md:grid-cols-2 gap-3">
                <label class="text-sm">Recipient
                    <input name="recipient" required maxlength="255" value="{{ old('recipient', $address?->recipient) }}" class="block w-full border rounded px-3 py-2">
                </label>
                <label class="text-sm">Phone
                    <input name="phone" required maxlength="20" value="{{ old('phone', $address?->phone) }}" class="block w-full border rounded px-3 py-2">
                </label>
                <label class="text-sm md:col-span-2">Street
                    <input name="street" required maxlength="255" value="{{ old('street', $address?->street) }}" class="block w-full border rounded px-3 py-2">
                </label>
                <label class="text-sm">Barangay
                    <input name="barangay" maxlength="255" value="{{ old('barangay', $address?->barangay) }}" class="block w-full border rounded px-3 py-2">
                </label>
                <label class="text-sm">City / Municipality
                    <input name="city" required maxlength="255" value="{{ old('city', $address?->city) }}" class="block w-full border rounded px-3 py-2">
                </label>
                <label class="text-sm">Province
                    <input name="province" required maxlength="255" value="{{ old('province', $address?->province) }}" class="block w-full border rounded px-3 py-2">
                </label>
                <label class="text-sm">Region
                    <input name="region" maxlength="255" value="{{ old('region', $address?->region) }}" class="block w-full border rounded px-3 py-2">
                </label>
                <label class="text-sm">Postal code
                    <input name="postal_code" maxlength="10" value="{{ old('postal_code', $address?->postal_code) }}" class="block w-full border rounded px-3 py-2">
                </label>
            </div>
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Payment method</h2>
            <label class="flex gap-2"><input type="radio" name="payment_method" value="cod" checked> Cash on delivery</label>
            <label class="flex gap-2"><input type="radio" name="payment_method" value="online"> Pay online (GCash / card)</label>
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Voucher</h2>
            {{-- TODO (Orders team): "Apply" button that shows the discount before placing the order --}}
            <input name="voucher_code" value="{{ old('voucher_code') }}" placeholder="Voucher code" class="border rounded px-3 py-2">
        </section>
    </div>

    <aside class="bg-white rounded shadow p-4 h-fit">
        <h2 class="font-semibold mb-3">Order summary</h2>
        <ul class="text-sm space-y-1 mb-3">
            @foreach ($items as $item)
                <li class="flex justify-between"><span>{{ $item->product->name }} × {{ $item->quantity }}</span><span>₱{{ number_format($item->lineTotal(), 2) }}</span></li>
            @endforeach
        </ul>
        <div class="border-t pt-3 text-sm space-y-1">
            <p class="flex justify-between"><span>Subtotal</span><span>₱{{ number_format($subtotal, 2) }}</span></p>
            <p class="flex justify-between"><span>Shipping</span><span>₱<span id="shipping-fee">{{ number_format($shippingFee, 2) }}</span></span></p>
            <p class="flex justify-between font-bold text-base"><span>Total</span><span>₱<span id="order-total">{{ number_format($subtotal + $shippingFee, 2) }}</span></span></p>
            <p class="text-xs text-gray-500">Voucher discount is applied when you place the order.</p>
        </div>
        <button class="w-full mt-4 bg-gray-900 text-white rounded py-2">Place order</button>
    </aside>
</form>

<script>
    const shippingRates = @json($shippingRates);
    const defaultShippingFee = @json($defaultShippingFee);
    const provinceInput = document.querySelector('[name="province"]');
    const regionInput = document.querySelector('[name="region"]');
    const shippingFeeOutput = document.getElementById('shipping-fee');
    const orderTotalOutput = document.getElementById('order-total');
    const subtotal = @json((float) $subtotal);

    function normalizeLocation(value) {
        return value.trim().toLocaleLowerCase();
    }

    function updateShippingFee() {
        const province = normalizeLocation(provinceInput.value);
        const region = normalizeLocation(regionInput.value);
        const provinceRate = shippingRates.find(rate =>
            rate.province && normalizeLocation(rate.province) === province
        );
        const regionRate = shippingRates.find(rate =>
            !rate.province && rate.region && normalizeLocation(rate.region) === region
        );
        const fee = provinceRate?.fee ?? regionRate?.fee ?? defaultShippingFee;

        shippingFeeOutput.textContent = Number(fee).toFixed(2);
        orderTotalOutput.textContent = (subtotal + Number(fee)).toFixed(2);
    }

    provinceInput.addEventListener('input', updateShippingFee);
    regionInput.addEventListener('input', updateShippingFee);
    updateShippingFee();
</script>
@endsection
