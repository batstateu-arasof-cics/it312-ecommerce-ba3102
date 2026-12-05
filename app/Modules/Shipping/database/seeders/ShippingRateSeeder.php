<?php

namespace App\Modules\Shipping\Database\Seeders;

use App\Modules\Shipping\Models\ShippingRate;
use Illuminate\Database\Seeder;

class ShippingRateSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['province' => 'Batangas', 'region' => 'CALABARZON', 'fee' => 180],
            ['province' => 'Cavite', 'region' => 'CALABARZON', 'fee' => 160],
            ['province' => 'Laguna', 'region' => 'CALABARZON', 'fee' => 170],
            ['province' => 'Rizal', 'region' => 'CALABARZON', 'fee' => 190],
            ['province' => null, 'region' => 'CALABARZON', 'fee' => 175],
            ['province' => null, 'region' => 'NCR', 'fee' => 150],
        ] as $rate) {
            ShippingRate::query()->updateOrCreate(
                ['province' => $rate['province'], 'region' => $rate['region']],
                ['fee' => $rate['fee']],
            );
        }
    }
}
