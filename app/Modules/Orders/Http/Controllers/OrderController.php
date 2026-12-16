<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Contracts\ShippingServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)->latest()->paginate(10);

        return view('orders::index', compact('orders'));
    }

    public function show(Request $request, Order $order, ShippingServiceInterface $shipping)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $order->load('items');
        $payment = Payment::where('order_id', $order->id)->latest()->first();
        $tracking = $shipping->getTracking($order->id);

        return view('orders::show', compact('order', 'payment', 'tracking'));
    }

    public function cancel(
        Request $request,
        Order $order,
        OrderServiceInterface $orders,
    ) {
        abort_unless($order->user_id === $request->user()->id, 403);

        try {
            $orders->updateStatus($order->id, Order::CANCELLED);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order '.$order->number().' cancelled.');
    }
}
