<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\ProductRequest;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Support\Facades\Storage;

/**
 * Admin pages for listing, creating, editing and deactivating products.
 * Products are deactivated instead of deleted because orders refer to them.
 */
class AdminProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->latest('id')->paginate(15);

        return view('catalog::admin.products.index', compact('products'));
    }

    public function create()
    {
        return view('catalog::admin.products.form', [
            'product' => new Product(['is_active' => true, 'stock' => 0]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(ProductRequest $request)
    {
        $data = collect($request->validated())->except('image')->all();
        $data['slug'] = Product::uniqueSlug($data['name']);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        Product::create($data);

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product)
    {
        return view('catalog::admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product)
    {
        $data = collect($request->validated())->except('image')->all();
        $data['is_active'] = $request->boolean('is_active');

        // Only change the slug when the name changes.
        if ($data['name'] !== $product->name) {
            $data['slug'] = Product::uniqueSlug($data['name'], $product->id);
        }

        if ($request->hasFile('image')) {
            $this->deleteStoredImage($product);
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($data);

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    /** Switch a product between active and inactive. */
    public function toggle(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);

        return redirect()->route('admin.products.index')->with(
            'success',
            $product->is_active ? 'Product activated.' : 'Product deactivated.'
        );
    }

    private function deleteStoredImage(Product $product): void
    {
        if ($product->image && ! $product->hasExternalImage()) {
            Storage::disk('public')->delete($product->image);
        }
    }
}
