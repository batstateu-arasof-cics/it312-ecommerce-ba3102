<?php

namespace Tests\Feature\Orders;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_order_list(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 50,
            'total' => 150,
            'payment_method' => 'cod',
            'shipping_address' => '123 Test St',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.orders.index'));

        $response->assertOk();
        $response->assertSee($order->number());
        $response->assertSee('Customer');
    }

    public function test_non_admin_cannot_view_order_list(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->get(route('admin.orders.index'))
            ->assertForbidden();
    }

    public function test_admin_can_update_order_status(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 50,
            'total' => 150,
            'payment_method' => 'cod',
            'shipping_address' => '123 Test St',
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'status' => Order::PAID,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame(Order::PAID, $order->fresh()->status);
    }

    public function test_admin_cannot_make_invalid_status_transition(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 50,
            'total' => 150,
            'payment_method' => 'cod',
            'shipping_address' => '123 Test St',
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'status' => Order::COMPLETED,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }
}
