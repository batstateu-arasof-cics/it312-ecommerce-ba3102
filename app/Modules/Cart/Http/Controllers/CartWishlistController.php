<?php

namespace App\Modules\Cart\Http\Controllers;

use App\Contracts\CatalogServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Models\WishlistItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Http\Request;

class CartWishlistController extends Controller
{
    public function __construct(private CatalogServiceInterface $catalog) {}

    public function index(Request $request)
    {
        $items = WishlistItem::with('product.category')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('cart::wishlist', compact('items'));
    }

    /** Add the product to the wishlist, or remove it when it is already saved. */
    public function toggle(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $item = WishlistItem::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        if ($item) {
            $item->delete();

            return back()->with('success', $product->name.' removed from your wishlist.');
        }

        WishlistItem::create([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);

        return back()->with('success', $product->name.' added to your wishlist.');
    }

    public function remove(Request $request, WishlistItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $item->delete();

        return back()->with('success', 'Removed from your wishlist.');
    }

    public function moveToCart(Request $request, WishlistItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $cartItem = CartItem::firstOrNew([
            'user_id' => $request->user()->id,
            'product_id' => $item->product_id,
        ]);

        $newQuantity = ($cartItem->quantity ?? 0) + 1;

        if (! $this->catalog->isAvailable($item->product_id, $newQuantity)) {
            return back()->with('error', $item->product->name.' does not have enough stock.');
        }

        $cartItem->quantity = $newQuantity;
        $cartItem->save();

        $name = $item->product->name;
        $item->delete();

        return redirect()->route('cart.index')->with('success', $name.' moved to your cart.');
    }
}
