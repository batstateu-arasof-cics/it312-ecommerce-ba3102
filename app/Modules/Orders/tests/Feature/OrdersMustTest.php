<?php

namespace App\Modules\Orders\Tests\Feature;

use App\Contracts\OrderServiceInterface;
use App\Models\User;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class OrdersMustTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_checkout_calculates_the_order_total(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 2])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'cod'])
            ->assertRedirect(route('orders.index'));

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->assertSame((float) ($product->price * 2 + 150), (float) $order->total);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_checkout_rejects_an_empty_cart(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'cod'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', 'Your cart is empty.');
    }

    public function test_checkout_rechecks_stock(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => $product->stock + 1,
        ]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'cod'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_pending_order_can_be_cancelled(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'cod'])
            ->assertRedirect(route('orders.index'));

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::COMPLETED,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 150,
            'total' => 250,
            'payment_method' => 'cod',
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(OrderServiceInterface::class)->updateStatus($order->id, Order::CANCELLED);
    }
}
