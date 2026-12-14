<?php

namespace App\Modules\Shipping\Http\Controllers;

use App\Events\OrderShipped;
use App\Http\Controllers\Controller;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminShipmentController extends Controller
{
    public function index(): View
    {
        $shipments = Shipment::with('order.user')->latest()->paginate(20);

        return view('shipping::admin.shipments.index', compact('shipments'));
    }

    public function ship(Request $request, Shipment $shipment): RedirectResponse
    {
        if ($shipment->status !== 'preparing') {
            return back()->with('error', 'Only preparing shipments can be marked as shipped.');
        }

        $shipment->update($request->validate([
            'courier' => ['required', 'string', 'max:255'],
            'tracking_number' => ['required', 'string', 'max:255'],
        ]) + [
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        OrderShipped::dispatch($shipment);

        return back()->with('success', 'Shipment marked as shipped.');
    }

    public function deliver(Shipment $shipment): RedirectResponse
    {
        if ($shipment->status !== 'shipped') {
            return back()->with('error', 'Only shipped shipments can be marked as delivered.');
        }

        $shipment->update([
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        return back()->with('success', 'Shipment marked as delivered.');
    }
}
