<?php

namespace Tests\Feature\Shipping;

use App\Events\OrderShipped;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AdminShippingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_shipping_rates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.shipping-rates.index'))
            ->assertOk()
            ->assertSee('Shipping rates');
        $this->actingAs($admin)->get(route('admin.shipping-rates.create'))->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.shipping-rates.store'), [
                'province' => 'Batangas',
                'region' => 'CALABARZON',
                'fee' => '125.50',
            ])
            ->assertRedirect(route('admin.shipping-rates.index'));

        $rate = ShippingRate::where('province', 'Batangas')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.shipping-rates.edit', $rate))
            ->assertOk()
            ->assertSee('Batangas');
        $this->assertDatabaseHas('shipping_rates', [
            'id' => $rate->id,
            'fee' => '125.50',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.shipping-rates.update', $rate), [
                'province' => 'Cavite',
                'region' => 'CALABARZON',
                'fee' => '90.00',
            ])
            ->assertRedirect(route('admin.shipping-rates.index'));

        $this->assertDatabaseHas('shipping_rates', [
            'id' => $rate->id,
            'province' => 'Cavite',
            'fee' => '90.00',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.shipping-rates.destroy', $rate))
            ->assertRedirect(route('admin.shipping-rates.index'));

        $this->assertDatabaseMissing('shipping_rates', ['id' => $rate->id]);
    }

    public function test_shipping_rate_requires_a_province_or_region(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.shipping-rates.store'), ['fee' => '100'])
            ->assertSessionHasErrors(['province', 'region']);

        $this->assertDatabaseCount('shipping_rates', 0);
    }

    public function test_non_admin_cannot_access_shipping_management(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.shipping-rates.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('admin.shipments.index'))
            ->assertForbidden();
    }

    public function test_admin_can_mark_a_preparing_shipment_shipped_and_dispatch_event(): void
    {
        Event::fake([OrderShipped::class]);

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'status' => 'preparing',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.shipments.index'))
            ->assertOk()
            ->assertSee($order->number())
            ->assertSee('Mark as shipped');

        $this->actingAs($admin)
            ->post(route('admin.shipments.ship', $shipment), [
                'courier' => 'Test Courier',
                'tracking_number' => 'TRACK-123',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'status' => 'shipped',
            'courier' => 'Test Courier',
            'tracking_number' => 'TRACK-123',
        ]);
        $this->assertNotNull($shipment->fresh()->shipped_at);
        Event::assertDispatched(OrderShipped::class);
    }

    public function test_admin_can_mark_a_shipped_shipment_delivered(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.shipments.deliver', $shipment))
            ->assertRedirect()
            ->assertSessionHas('success', 'Shipment marked as delivered.');

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'status' => 'delivered',
        ]);
        $this->assertNotNull($shipment->fresh()->delivered_at);
    }

    public function test_preparing_shipment_cannot_be_marked_delivered(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'status' => 'preparing',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.shipments.deliver', $shipment))
            ->assertRedirect()
            ->assertSessionHas('error', 'Only shipped shipments can be marked as delivered.');

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'status' => 'preparing',
        ]);
    }

    private function createOrder(User $customer): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'subtotal' => 100,
            'total' => 100,
        ]);
    }
}
