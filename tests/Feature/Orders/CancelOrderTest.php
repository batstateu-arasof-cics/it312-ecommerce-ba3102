<?php

namespace Tests\Feature\Orders;

use App\Models\User;
use App\Modules\Notifications\Mail\OrderNotificationMail;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CancelOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_cancel_a_pending_order_and_receives_an_email(): void
    {
        Mail::fake();

        $customer = $this->createUser('customer@example.test');
        $order = $this->createOrder($customer);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('success', 'Order cancelled.');

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_cancelled',
            'status' => 'sent',
        ]);
        Mail::assertSent(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo($customer->email)
            && $mail->template === 'order_cancelled'
            && str_contains($mail->render(), $order->number())
        );
    }

    public function test_customer_cannot_cancel_another_users_order(): void
    {
        $owner = $this->createUser('owner@example.test');
        $otherCustomer = $this->createUser('other@example.test');
        $order = $this->createOrder($owner);

        $this->actingAs($otherCustomer)
            ->post(route('orders.cancel', $order))
            ->assertForbidden();

        $this->assertSame(Order::PENDING, $order->fresh()->status);
        $this->assertDatabaseMissing('notification_logs', ['template' => 'order_cancelled']);
    }

    public function test_customer_cannot_cancel_an_order_after_it_has_been_paid(): void
    {
        $customer = $this->createUser('customer@example.test');
        $order = $this->createOrder($customer, Order::PAID);

        $this->actingAs($customer)
            ->from(route('orders.index'))
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHasErrors('order');

        $this->assertSame(Order::PAID, $order->fresh()->status);
        $this->assertDatabaseMissing('notification_logs', ['template' => 'order_cancelled']);
    }

    private function createUser(string $email): User
    {
        return User::create([
            'name' => 'Test Customer',
            'email' => $email,
            'password' => 'password',
            'role' => 'customer',
        ]);
    }

    private function createOrder(User $customer, string $status = Order::PENDING): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'status' => $status,
            'subtotal' => 42,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => 42,
        ]);
    }
}
