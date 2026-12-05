<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Contracts\CartServiceInterface;
use App\Contracts\OrderServiceInterface;
use App\Contracts\PaymentServiceInterface;
use App\Contracts\ShippingServiceInterface;
use App\Contracts\UserServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Shipping\Models\ShippingRate;
use App\Modules\Shipping\Services\ShippingService;
use App\Modules\Users\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function show(
        Request $request,
        CartServiceInterface $cart,
        UserServiceInterface $users,
        ShippingServiceInterface $shipping,
    ) {
        $userId = $request->user()->id;
        $items = $cart->getItems($userId);

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $address = $users->getDefaultAddress($userId);
        $subtotal = $cart->getSubtotal($userId);
        $shippingFee = $shipping->getShippingFee($address);
        $shippingRates = ShippingRate::query()
            ->get(['province', 'region', 'fee'])
            ->map(fn (ShippingRate $rate): array => [
                'province' => $rate->province,
                'region' => $rate->region,
                'fee' => (float) $rate->fee,
            ])
            ->values();
        $defaultShippingFee = ShippingService::DEFAULT_FEE;

        return view('orders::checkout', compact(
            'items',
            'address',
            'subtotal',
            'shippingFee',
            'shippingRates',
            'defaultShippingFee',
        ));
    }

    public function store(Request $request, OrderServiceInterface $orders, PaymentServiceInterface $payments)
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:cod,online'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'recipient' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
        ]);

        // TODO (Orders team): re-check stock for every item before creating the order (CatalogServiceInterface::isAvailable)

        $userId = (int) $request->user()->id;
        $addressData = $request->only([
            'recipient',
            'phone',
            'street',
            'barangay',
            'city',
            'province',
            'region',
            'postal_code',
        ]);
        $address = DB::transaction(function () use ($userId, $addressData): Address {
            $address = Address::query()
                ->where('user_id', $userId)
                ->orderByDesc('is_default')
                ->latest()
                ->first();

            if ($address) {
                $address->update([...$addressData, 'is_default' => true]);
            } else {
                $address = Address::create([...$addressData, 'user_id' => $userId, 'is_default' => true]);
            }

            Address::query()
                ->where('user_id', $userId)
                ->whereKeyNot($address->getKey())
                ->update(['is_default' => false]);

            return $address;
        });

        $order = $orders->createFromCart($userId, [
            ...$data,
            'address_id' => $address->getKey(),
        ]);
        $payment = $payments->createPayment($order, $data['payment_method']);

        if ($payment->checkout_url) {
            return redirect()->away($payment->checkout_url); // online payment (Payments team)
        }

        return redirect()->route('orders.index')->with('success', 'Order '.$order->number().' placed.');
    }
}
