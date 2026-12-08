<?php

namespace Tests\Feature\Inventory;

use App\Contracts\InventoryServiceInterface;
use App\Events\StockLow;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class InventoryStockTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function placeOrder(Product $product, int $quantity): Order
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => $quantity]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        return Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
    }

    public function test_placing_an_order_deducts_stock_and_records_a_sale(): void
    {
        $product = Product::where('name', 'Kapeng Barako 250g')->first();
        $stockBefore = $product->stock;

        $order = $this->placeOrder($product, 2);

        $this->assertSame($stockBefore - 2, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'order_id' => $order->id,
            'change' => -2,
            'reason' => 'sale',
        ]);
    }

    public function test_cancelling_an_order_restores_stock_only_once(): void
    {
        $product = Product::where('name', 'Kapeng Barako 250g')->first();
        $stockBefore = $product->stock;

        $order = $this->placeOrder($product, 2);
        $this->assertSame($stockBefore - 2, $product->fresh()->stock);

        $inventory = app(InventoryServiceInterface::class);
        $inventory->restoreStock($order->load('items'));
        $inventory->restoreStock($order->fresh()->load('items')); // second call must do nothing

        $this->assertSame($stockBefore, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'order_id' => $order->id,
            'change' => 2,
            'reason' => 'cancel',
        ]);
        $this->assertSame(1, StockMovement::where('order_id', $order->id)->where('reason', 'cancel')->count());
    }

    public function test_stock_low_fires_when_stock_reaches_the_threshold(): void
    {
        Event::fake([StockLow::class]);

        $product = Product::where('name', 'Sagada Coffee 500g')->first(); // seeded with stock 3

        $this->placeOrder($product, 1); // 3 -> 2, at or below the threshold of 5

        Event::assertDispatched(StockLow::class, fn ($event) => $event->product->id === $product->id);
    }

    public function test_stock_low_does_not_fire_when_stock_stays_high(): void
    {
        Event::fake([StockLow::class]);

        $product = Product::where('name', 'Kapeng Barako 250g')->first(); // seeded with stock 25

        $this->placeOrder($product, 2); // 25 -> 23

        Event::assertNotDispatched(StockLow::class);
    }
}
