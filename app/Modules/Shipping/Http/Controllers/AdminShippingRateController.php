<?php

namespace App\Modules\Shipping\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Shipping\Models\ShippingRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminShippingRateController extends Controller
{
    public function index(): View
    {
        $rates = ShippingRate::query()
            ->orderBy('province')
            ->orderBy('region')
            ->paginate(20);

        return view('shipping::admin.shipping-rates.index', compact('rates'));
    }

    public function create(): View
    {
        return view('shipping::admin.shipping-rates.create');
    }

    public function store(Request $request): RedirectResponse
    {
        ShippingRate::create($request->validate($this->rules()));

        return to_route('admin.shipping-rates.index')->with('success', 'Shipping rate created.');
    }

    public function edit(ShippingRate $shippingRate): View
    {
        return view('shipping::admin.shipping-rates.edit', compact('shippingRate'));
    }

    public function update(Request $request, ShippingRate $shippingRate): RedirectResponse
    {
        $shippingRate->update($request->validate($this->rules()));

        return to_route('admin.shipping-rates.index')->with('success', 'Shipping rate updated.');
    }

    public function destroy(ShippingRate $shippingRate): RedirectResponse
    {
        $shippingRate->delete();

        return to_route('admin.shipping-rates.index')->with('success', 'Shipping rate deleted.');
    }

    private function rules(): array
    {
        return [
            'province' => ['nullable', 'string', 'max:255', 'required_without:region'],
            'region' => ['nullable', 'string', 'max:255', 'required_without:province'],
            'fee' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }
}
