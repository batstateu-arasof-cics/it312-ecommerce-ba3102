<?php

namespace App\Modules\Shipping\Services;

use App\Contracts\ShippingServiceInterface;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingRate;
use App\Modules\Users\Models\Address;

class ShippingService implements ShippingServiceInterface
{
    /** Used when there is no address or no matching rate. */
    public const DEFAULT_FEE = 150.00;

    public function getShippingFee(?Address $address): float
    {
        if ($address !== null) {
            $province = trim((string) $address->province);

            if ($province !== '') {
                $rate = ShippingRate::query()
                    ->whereNotNull('province')
                    ->whereRaw('LOWER(TRIM(province)) = ?', [strtolower($province)])
                    ->first();

                if ($rate !== null) {
                    return (float) $rate->fee;
                }
            }

            $region = trim((string) $address->region);

            if ($region !== '') {
                $rate = ShippingRate::query()
                    ->whereNull('province')
                    ->whereNotNull('region')
                    ->whereRaw('LOWER(TRIM(region)) = ?', [strtolower($region)])
                    ->first();

                if ($rate !== null) {
                    return (float) $rate->fee;
                }
            }
        }

        return self::DEFAULT_FEE;
    }

    public function getTracking(int $orderId): ?Shipment
    {
        return Shipment::where('order_id', $orderId)->first();
    }
}
