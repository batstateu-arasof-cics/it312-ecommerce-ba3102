<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryStockPageTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_admin_sees_every_product_with_its_stock(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $product = Product::first();

        $this->actingAs($admin)
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_only_low_products_are_marked_low_stock(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();

        Product::query()->update(['stock' => 100]);
        $this->actingAs($admin)
            ->get(route('admin.inventory.index'))
            ->assertDontSee('Low stock');

        Product::first()->update(['stock' => 1]);

        $this->actingAs($admin)
            ->get(route('admin.inventory.index'))
            ->assertSee('Low stock');
    }

    public function test_customers_and_guests_cannot_open_the_page(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        $this->get(route('admin.inventory.index'))
            ->assertRedirect();

        $this->actingAs($customer)
            ->get(route('admin.inventory.index'))
            ->assertForbidden();
    }
}