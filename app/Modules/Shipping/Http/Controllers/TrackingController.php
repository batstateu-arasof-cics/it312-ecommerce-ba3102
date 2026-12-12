<?php

namespace App\Modules\Shipping\Http\Controllers;

use App\Contracts\ShippingServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function show(Request $request, Order $order, ShippingServiceInterface $shipping): View
    {
        abort_unless((int) $request->user()->getKey() === (int) $order->user_id, 403);

        $shipment = $shipping->getTracking((int) $order->getKey());

        return view('shipping::tracking', compact('order', 'shipment'));
    }
}
