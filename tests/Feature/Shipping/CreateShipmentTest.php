<?php

namespace Tests\Feature\Shipping;

use App\Events\OrderPlaced;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateShipmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_placed_creates_one_preparing_shipment_per_order(): void
    {
        $user = User::factory()->create();
        $orders = collect([1, 2])->map(fn () => Order::create([
            'user_id' => $user->id,
            'subtotal' => 100,
            'total' => 100,
        ]));

        foreach ($orders as $order) {
            OrderPlaced::dispatch($order);
        }

        OrderPlaced::dispatch($orders->first());

        $this->assertDatabaseCount('shipments', 2);

        foreach ($orders as $order) {
            $this->assertDatabaseHas('shipments', [
                'order_id' => $order->id,
                'status' => 'preparing',
            ]);
        }
    }
}
