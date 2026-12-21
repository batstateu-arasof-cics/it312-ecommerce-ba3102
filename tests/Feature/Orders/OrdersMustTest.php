<?php

namespace Tests\Feature\Orders;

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
            ->assertSessionHas('error', 'Insufficient stock for '.$product->name.'.');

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
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('success', 'Order cancelled.');

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
    }

    public function test_completed_order_cannot_be_cancelled(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $order = $this->createOrderFor($customer, Order::COMPLETED);

        $this->actingAs($customer)
            ->from(route('orders.show', $order))
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHasErrors('order');

        $this->assertSame(Order::COMPLETED, $order->fresh()->status);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $order = $this->createOrderFor($customer, Order::COMPLETED);

        $this->expectException(InvalidArgumentException::class);

        app(OrderServiceInterface::class)->updateStatus($order->id, Order::CANCELLED);
    }

    public function test_admin_can_filter_orders_by_status(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $pending = $this->createOrderFor($customer, Order::PENDING);
        $paid = $this->createOrderFor($customer, Order::PAID);

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['status' => Order::PAID]))
            ->assertOk()
            ->assertSee($paid->number())
            ->assertDontSee($pending->number());
    }

    public function test_admin_can_update_order_status(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $order = $this->createOrderFor($customer, Order::PENDING);

        $this->actingAs($admin)
            ->from(route('admin.orders.index'))
            ->patch(route('admin.orders.status', $order), ['status' => Order::PAID])
            ->assertRedirect(route('admin.orders.index'))
            ->assertSessionHas('success', 'Order '.$order->number().' updated.');

        $this->assertSame(Order::PAID, $order->fresh()->status);
    }

    public function test_admin_status_update_rejects_an_invalid_transition(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $order = $this->createOrderFor($customer, Order::COMPLETED);

        $this->actingAs($admin)
            ->from(route('admin.orders.index'))
            ->patch(route('admin.orders.status', $order), ['status' => Order::PENDING])
            ->assertRedirect(route('admin.orders.index'))
            ->assertSessionHas('error');

        $this->assertSame(Order::COMPLETED, $order->fresh()->status);
    }

    public function test_non_admin_cannot_manage_orders(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $order = $this->createOrderFor($customer, Order::PENDING);

        $this->actingAs($customer)
            ->get(route('admin.orders.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch(route('admin.orders.status', $order), ['status' => Order::PAID])
            ->assertForbidden();

        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }

    private function createOrderFor(User $user, string $status): Order
    {
        return Order::create([
            'user_id' => $user->id,
            'status' => $status,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 150,
            'total' => 250,
            'payment_method' => 'cod',
        ]);
    }
}
