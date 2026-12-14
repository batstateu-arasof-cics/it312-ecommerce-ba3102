<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;

class InventoryController extends Controller
{
    public function index()
    {
        $products = Product::orderBy('stock')->orderBy('name')->get();
        $threshold = config('inventory.low_stock_threshold');

        return view('inventory::index', compact('products', 'threshold'));
    }
}