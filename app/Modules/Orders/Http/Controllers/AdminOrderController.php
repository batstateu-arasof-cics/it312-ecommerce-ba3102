<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use InvalidArgumentException;

class AdminOrderController extends Controller
{
    public function __construct(private OrderServiceInterface $orders) {}

    public function index()
    {
        $orders = Order::with('user')->latest()->paginate(15);
        $statuses = Order::STATUSES;

        return view('orders::admin.index', compact('orders', 'statuses'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', Order::STATUSES)],
        ]);

        $status = $validated['status'];

        if (! $order->canTransitionTo($status)) {
            return back()->with('error', "Cannot change order {$order->number()} from {$order->status} to {$status}.");
        }

        try {
            $this->orders->updateStatus($order->id, $status);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Order {$order->number()} updated to {$status}.");
    }
}
