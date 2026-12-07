<?php

namespace Tests\Feature\Cart;

use App\Models\User;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Models\WishlistItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartWishlistTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function customer(): User
    {
        return User::where('email', 'customer@shop.test')->firstOrFail();
    }

    public function test_customer_cannot_add_more_than_the_available_stock(): void
    {
        $customer = $this->customer();
        $product = Product::first();

        $this->actingAs($customer)
            ->from(route('catalog.show', $product))
            ->post(route('cart.add', $product), ['quantity' => $product->stock + 1])
            ->assertRedirect(route('catalog.show', $product))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_customer_can_update_the_quantity_of_their_cart_item(): void
    {
        $customer = $this->customer();
        $product = Product::first();
        $item = CartItem::create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 4])
            ->assertRedirect();

        $this->assertSame(4, $item->fresh()->quantity);
    }

    public function test_quantity_update_is_limited_by_stock(): void
    {
        $customer = $this->customer();
        $product = Product::first();
        $item = CartItem::create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer)
            ->from(route('cart.index'))
            ->patch(route('cart.update', $item), ['quantity' => $product->stock + 1])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_customer_can_remove_their_cart_item(): void
    {
        $customer = $this->customer();
        $product = Product::first();
        $item = CartItem::create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 2]);

        $this->actingAs($customer)
            ->delete(route('cart.remove', $item))
            ->assertRedirect();

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_customer_cannot_update_or_remove_another_users_cart_item(): void
    {
        $other = User::factory()->create();
        $product = Product::first();
        $item = CartItem::create(['user_id' => $other->id, 'product_id' => $product->id, 'quantity' => 1]);
        $customer = $this->customer();

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 2])
            ->assertForbidden();

        $this->actingAs($customer)
            ->delete(route('cart.remove', $item))
            ->assertForbidden();

        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_guest_cannot_open_the_wishlist(): void
    {
        $this->get(route('wishlist.index'))->assertRedirect(route('login'));
    }

    public function test_customer_can_add_and_remove_a_product_from_the_wishlist(): void
    {
        $customer = $this->customer();
        $product = Product::first();

        $this->actingAs($customer)
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($customer)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee($product->name);

        $this->actingAs($customer)
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect();

        $this->assertDatabaseMissing('wishlist_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_product_page_shows_the_wishlist_button_state(): void
    {
        $customer = $this->customer();
        $product = Product::first();

        $this->actingAs($customer)
            ->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Add to wishlist');

        WishlistItem::create(['user_id' => $customer->id, 'product_id' => $product->id]);

        $this->actingAs($customer)
            ->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Remove from wishlist');
    }

    public function test_customer_cannot_remove_another_users_wishlist_item(): void
    {
        $other = User::factory()->create();
        $product = Product::first();
        $item = WishlistItem::create(['user_id' => $other->id, 'product_id' => $product->id]);

        $this->actingAs($this->customer())
            ->delete(route('wishlist.remove', $item))
            ->assertForbidden();

        $this->assertDatabaseHas('wishlist_items', ['id' => $item->id]);
    }

    public function test_customer_can_move_a_wishlist_item_to_the_cart(): void
    {
        $customer = $this->customer();
        $product = Product::first();
        $item = WishlistItem::create(['user_id' => $customer->id, 'product_id' => $product->id]);

        $this->actingAs($customer)
            ->post(route('wishlist.move', $item))
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
        $this->assertDatabaseMissing('wishlist_items', ['id' => $item->id]);
    }

    public function test_out_of_stock_wishlist_item_cannot_be_moved_to_the_cart(): void
    {
        $customer = $this->customer();
        $product = Product::first();
        $product->update(['stock' => 0]);
        $item = WishlistItem::create(['user_id' => $customer->id, 'product_id' => $product->id]);

        $this->actingAs($customer)
            ->from(route('wishlist.index'))
            ->post(route('wishlist.move', $item))
            ->assertRedirect(route('wishlist.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
        $this->assertDatabaseHas('wishlist_items', ['id' => $item->id]);
    }
}
