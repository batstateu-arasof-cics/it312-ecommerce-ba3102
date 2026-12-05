<?php

namespace App\Modules\Shipping\Http\Controllers;

use App\Events\OrderShipped;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminShipmentController extends Controller
{
    public function index(): View
    {
        $shipments = Shipment::query()
            ->with('order.user')
            ->latest()
            ->paginate(15);

        return view('shipping::admin.shipments.index', compact('shipments'));
    }

    public function ship(Request $request, Shipment $shipment): RedirectResponse
    {
        $validated = $request->validate([
            'courier' => ['required', 'string', 'max:255'],
            'tracking_number' => ['required', 'string', 'max:255'],
        ]);

        $shipment = DB::transaction(function () use ($shipment, $validated): Shipment {
            $lockedShipment = Shipment::query()
                ->lockForUpdate()
                ->findOrFail($shipment->getKey());

            abort_unless($lockedShipment->status === 'preparing', 409, 'This shipment has already been processed.');

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($lockedShipment->order_id);

            abort_if($order->status === Order::CANCELLED, 409, 'Cancelled orders cannot be shipped.');

            $lockedShipment->update([
                ...$validated,
                'status' => 'shipped',
                'shipped_at' => now(),
            ]);

            return $lockedShipment;
        });

        OrderShipped::dispatch($shipment);

        return redirect()
            ->route('admin.shipments.index')
            ->with('success', 'Shipment marked as shipped.');
    }
}
