<?php

namespace Tests\Feature\Notifications;

use App\Events\OrderCancelled;
use App\Events\OrderPlaced;
use App\Events\OrderShipped;
use App\Events\PaymentConfirmed;
use App\Events\StockLow;
use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Notifications\Mail\OrderNotificationMail;
use App\Modules\Notifications\Models\NotificationLog;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationEmailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_placed_sends_a_templated_email_with_order_items_and_logs_it(): void
    {
        Mail::fake();

        $customer = $this->createUser();
        $order = $this->createOrder($customer);
        $product = $this->createProduct();
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'unit_price' => 25,
        ]);

        OrderPlaced::dispatch($order);

        Mail::assertSent(OrderNotificationMail::class, function (OrderNotificationMail $mail) use ($customer, $product): bool {
            $body = $mail->render();

            return $mail->hasTo($customer->email)
                && $mail->template === 'order_placed'
                && str_contains($body, $product->name)
                && str_contains($body, '₱25.00')
                && str_contains($body, '₱50.00');
        });
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_placed',
            'status' => 'sent',
        ]);
    }

    public function test_payment_confirmation_sends_a_receipt_to_the_order_customer(): void
    {
        Mail::fake();

        $customer = $this->createUser();
        $order = $this->createOrder($customer);
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => 'paid',
            'amount' => 42,
            'paid_at' => now(),
        ]);

        PaymentConfirmed::dispatch($payment);

        Mail::assertSent(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo($customer->email)
            && $mail->template === 'payment_confirmed'
            && str_contains($mail->render(), $order->number())
            && str_contains($mail->render(), 'Payment receipt')
        );
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'payment_confirmed',
            'status' => 'sent',
        ]);
    }

    public function test_order_cancellation_sends_an_email_to_the_customer(): void
    {
        Mail::fake();

        $customer = $this->createUser();
        $order = $this->createOrder($customer, Order::CANCELLED);

        OrderCancelled::dispatch($order);

        Mail::assertSent(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo($customer->email)
            && $mail->template === 'order_cancelled'
            && str_contains($mail->render(), $order->number())
        );
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_cancelled',
            'status' => 'sent',
        ]);
    }

    public function test_shipment_event_sends_tracking_details_to_the_customer(): void
    {
        Mail::fake();

        $customer = $this->createUser();
        $order = $this->createOrder($customer, Order::PAID);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'courier' => 'Test Courier',
            'tracking_number' => 'TRACK-123',
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        OrderShipped::dispatch($shipment);

        Mail::assertSent(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo($customer->email)
            && $mail->template === 'order_shipped'
            && str_contains($mail->render(), 'TRACK-123')
            && str_contains($mail->render(), 'Test Courier')
        );
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_shipped',
            'status' => 'sent',
        ]);
    }

    public function test_low_stock_event_sends_an_email_to_every_admin_only(): void
    {
        Mail::fake();

        $this->createUser('admin');
        $this->createUser('admin', 'other-admin@example.test');
        $customer = $this->createUser();
        $admins = User::query()->where('role', 'admin')->get();

        StockLow::dispatch($this->createProduct(stock: 2));

        Mail::assertSentTimes(OrderNotificationMail::class, $admins->count());
        $sent = Mail::sent(OrderNotificationMail::class);
        foreach ($admins as $admin) {
            $this->assertCount(1, $sent->filter(fn (OrderNotificationMail $mail): bool => $mail->hasTo($admin->email)));
        }
        $this->assertCount(0, $sent->filter(fn (OrderNotificationMail $mail): bool => $mail->hasTo($customer->email)));
        $this->assertSame($admins->count(), NotificationLog::where('template', 'stock_low')->count());
    }

    public function test_order_dropping_stock_to_threshold_sends_low_stock_email_to_admin(): void
    {
        Mail::fake();

        $admin = $this->createUser('admin');
        $customer = $this->createUser();
        $order = $this->createOrder($customer);
        $product = $this->createProduct(stock: 6);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 25,
        ]);

        OrderPlaced::dispatch($order);

        $this->assertSame(5, $product->fresh()->stock);
        Mail::assertSent(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo($admin->email)
            && $mail->template === 'stock_low'
            && str_contains($mail->render(), $product->name)
            && str_contains($mail->render(), 'Low-stock threshold: 5')
        );
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $admin->id,
            'template' => 'stock_low',
            'status' => 'sent',
        ]);
    }

    private function createUser(string $role = 'customer', ?string $email = null): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => $email ?? $role.'@example.test',
            'password' => 'password',
            'role' => $role,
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

    private function createProduct(int $stock = 10): Product
    {
        $category = Category::create(['name' => 'Test Category', 'slug' => 'test-category']);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Test Product',
            'slug' => 'test-product',
            'description' => 'Test item',
            'price' => 25,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }
}
