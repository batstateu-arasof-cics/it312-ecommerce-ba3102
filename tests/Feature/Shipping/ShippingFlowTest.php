<?php

namespace Tests\Feature\Shipping;

use App\Contracts\ShippingServiceInterface;
use App\Events\OrderPlaced;
use App\Models\User;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Notifications\Mail\OrderNotificationMail;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Database\Seeders\ShippingRateSeeder;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingRate;
use App\Modules\Shipping\Services\ShippingService;
use App\Modules\Users\Models\Address;
use App\Modules\Users\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ShippingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipping_fee_prefers_province_then_region_and_uses_default_when_unmatched(): void
    {
        ShippingRate::create(['province' => 'Cavite', 'region' => 'CALABARZON', 'fee' => 160]);
        ShippingRate::create(['province' => null, 'region' => 'CALABARZON', 'fee' => 175]);

        $shipping = app(ShippingServiceInterface::class);
        $address = new Address(['province' => 'cavite', 'region' => 'calabarzon']);

        $this->assertSame(160.0, $shipping->getShippingFee($address));

        $address->province = 'Unlisted Province';
        $this->assertSame(175.0, $shipping->getShippingFee($address));

        $address->region = 'Unlisted Region';
        $this->assertSame(ShippingService::DEFAULT_FEE, $shipping->getShippingFee($address));
        $this->assertSame(150.0, $shipping->getShippingFee(null));
    }

    public function test_shipping_rate_seeder_is_repeatable_and_includes_four_provinces(): void
    {
        $seeder = app(ShippingRateSeeder::class);
        $seeder->run();
        $seeder->run();

        $this->assertDatabaseCount('shipping_rates', 6);
        $this->assertDatabaseHas('shipping_rates', ['province' => 'Batangas']);
        $this->assertDatabaseHas('shipping_rates', ['province' => 'Cavite']);
        $this->assertDatabaseHas('shipping_rates', ['province' => 'Laguna']);
        $this->assertDatabaseHas('shipping_rates', ['province' => 'Rizal']);
        $this->assertDatabaseHas('shipping_rates', ['province' => null, 'region' => 'CALABARZON']);
    }

    public function test_default_address_prefers_marked_address_then_falls_back_to_latest(): void
    {
        $customer = $this->createUser();
        $older = Address::create([
            'user_id' => $customer->id,
            'recipient' => 'Older',
            'phone' => '09123456789',
            'street' => '1 Older Street',
            'city' => 'Imus',
            'province' => 'Cavite',
        ]);
        $default = Address::create([
            'user_id' => $customer->id,
            'recipient' => 'Default',
            'phone' => '09123456789',
            'street' => '2 Default Street',
            'city' => 'Imus',
            'province' => 'Cavite',
            'is_default' => true,
        ]);
        $latest = Address::create([
            'user_id' => $customer->id,
            'recipient' => 'Latest',
            'phone' => '09123456789',
            'street' => '3 Latest Street',
            'city' => 'Imus',
            'province' => 'Cavite',
        ]);
        DB::table('addresses')->where('id', $older->id)->update(['created_at' => now()->subDays(3)]);
        DB::table('addresses')->where('id', $default->id)->update(['created_at' => now()->subDays(2)]);
        DB::table('addresses')->where('id', $latest->id)->update(['created_at' => now()->subDay()]);

        $users = app(UserService::class);
        $this->assertSame($default->id, $users->getDefaultAddress($customer->id)?->id);

        DB::table('addresses')->where('id', $default->id)->update(['is_default' => false]);
        $this->assertSame($latest->id, $users->getDefaultAddress($customer->id)?->id);
        $this->assertNotSame($older->id, $users->getDefaultAddress($customer->id)?->id);
    }

    public function test_order_placed_creates_only_one_preparing_shipment(): void
    {
        $customer = $this->createUser();
        $order = $this->createOrder($customer);

        OrderPlaced::dispatch($order);
        OrderPlaced::dispatch($order);

        $this->assertDatabaseCount('shipments', 1);
        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->id,
            'status' => 'preparing',
        ]);
    }

    public function test_checkout_displays_and_charges_the_rate_for_the_submitted_address(): void
    {
        Mail::fake();

        $customer = $this->createUser();
        $product = $this->createProduct();
        CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
        ShippingRate::create(['province' => 'Cavite', 'region' => 'CALABARZON', 'fee' => 160]);
        ShippingRate::create(['province' => null, 'region' => 'CALABARZON', 'fee' => 175]);
        Address::create([
            'user_id' => $customer->id,
            'recipient' => 'Customer',
            'phone' => '09123456789',
            'street' => '1 Test Street',
            'city' => 'Imus',
            'province' => 'Cavite',
            'region' => 'CALABARZON',
            'is_default' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('id="shipping-fee">160.00', false);

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'payment_method' => 'cod',
                'recipient' => 'Customer',
                'phone' => '09123456789',
                'street' => '1 Test Street',
                'city' => 'Imus',
                'province' => 'Unlisted Province',
                'region' => 'CALABARZON',
            ])
            ->assertRedirect(route('orders.index'));

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(175.0, (float) $order->shipping_fee);
        $this->assertSame('Unlisted Province', $order->address->province);
        $this->assertDatabaseHas('addresses', [
            'id' => $order->address_id,
            'user_id' => $customer->id,
            'is_default' => true,
        ]);
    }

    public function test_tracking_page_is_visible_only_to_the_order_owner(): void
    {
        $owner = $this->createUser();
        $otherCustomer = $this->createUser('customer', 'other@example.test');
        $order = $this->createOrder($owner);
        Shipment::create([
            'order_id' => $order->id,
            'tracking_number' => 'OWNER-TRACK',
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('shipping.tracking', $order))
            ->assertOk()
            ->assertSee('OWNER-TRACK');

        $this->actingAs($otherCustomer)
            ->get(route('shipping.tracking', $order))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('admin.shipments.index'))
            ->assertForbidden();
    }

    public function test_admin_can_mark_a_shipment_shipped_and_customer_gets_tracking_email(): void
    {
        Mail::fake();

        $customer = $this->createUser();
        $admin = $this->createUser('admin');
        $order = $this->createOrder($customer, Order::PAID);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'status' => 'preparing',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.shipments.index'))
            ->assertOk()
            ->assertSee('Mark shipped');

        $this->actingAs($admin)
            ->post(route('admin.shipments.ship', $shipment), [
                'courier' => 'Test Courier',
                'tracking_number' => 'SHIP-456',
            ])
            ->assertRedirect(route('admin.shipments.index'));

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'status' => 'shipped',
            'courier' => 'Test Courier',
            'tracking_number' => 'SHIP-456',
        ]);
        $this->assertSame(Order::SHIPPED, $order->fresh()->status);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_shipped',
            'status' => 'sent',
        ]);
        Mail::assertSent(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo($customer->email)
            && $mail->template === 'order_shipped'
            && str_contains($mail->render(), 'SHIP-456')
        );

        $this->actingAs($admin)
            ->post(route('admin.shipments.ship', $shipment), [
                'courier' => 'Test Courier',
                'tracking_number' => 'SHIP-456',
            ])
            ->assertStatus(409);
        Mail::assertSent(OrderNotificationMail::class, 1);
    }

    public function test_admin_cannot_ship_a_cancelled_order(): void
    {
        Mail::fake();

        $customer = $this->createUser();
        $admin = $this->createUser('admin');
        $order = $this->createOrder($customer, Order::CANCELLED);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'status' => 'preparing',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.shipments.index'))
            ->assertOk()
            ->assertSee('This order was cancelled and cannot be shipped.')
            ->assertDontSee('Mark shipped');

        $this->actingAs($admin)
            ->post(route('admin.shipments.ship', $shipment), [
                'courier' => 'Test Courier',
                'tracking_number' => 'CANCELLED-123',
            ])
            ->assertStatus(409);

        $this->assertSame('preparing', $shipment->fresh()->status);
        $this->assertDatabaseMissing('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_shipped',
        ]);
        Mail::assertSentTimes(OrderNotificationMail::class, 0);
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

    private function createProduct(): Product
    {
        $category = Category::create(['name' => 'Shipping Test', 'slug' => 'shipping-test']);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Shipping Test Product',
            'slug' => 'shipping-test-product',
            'description' => 'Shipping checkout test item',
            'price' => 25,
            'stock' => 10,
            'is_active' => true,
        ]);
    }
}
