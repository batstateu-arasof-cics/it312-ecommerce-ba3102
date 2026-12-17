<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use InvalidArgumentException;

class AdminOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('user')->latest();

        if ($request->filled('status') && in_array($request->string('status')->toString(), Order::STATUSES, true)) {
            $query->where('status', $request->string('status')->toString());
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('orders::admin-index', compact('orders'));
    }

    public function updateStatus(
        Request $request,
        Order $order,
        OrderServiceInterface $orders,
    ) {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', Order::STATUSES)],
        ]);

        try {
            $orders->updateStatus($order->id, $data['status']);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Order '.$order->number().' updated.');
    }
}
