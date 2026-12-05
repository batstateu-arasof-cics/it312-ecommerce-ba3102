<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)->latest()->paginate(10);

        return view('orders::index', compact('orders'));
    }

    public function cancel(Request $request, Order $order, OrderServiceInterface $orders): RedirectResponse
    {
        abort_unless((int) $request->user()->getKey() === (int) $order->user_id, 403);

        if ($order->status !== Order::PENDING) {
            return back()->withErrors(['order' => 'Only pending orders can be cancelled.']);
        }

        try {
            $orders->updateStatus((int) $order->getKey(), Order::CANCELLED);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return redirect()
            ->route('orders.index')
            ->with('success', 'Order cancelled.');
    }
}
