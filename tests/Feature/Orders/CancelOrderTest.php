<?php

namespace Tests\Feature\Orders;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancelOrderTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_pending_order_can_be_cancelled(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $order = $this->createOrder($customer, Order::PENDING);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::CANCELLED,
        ]);
    }

    public function test_non_pending_order_cannot_be_cancelled(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $order = $this->createOrder($customer, Order::PAID);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('error', 'Only pending orders can be cancelled.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::PAID,
        ]);
    }

    private function createOrder(User $customer, string $status): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'status' => $status,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => 100,
            'payment_method' => 'cod',
        ]);
    }
}
