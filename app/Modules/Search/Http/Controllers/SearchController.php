<?php

namespace App\Modules\Search\Http\Controllers;

use App\Contracts\SearchServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SearchController extends Controller
{
    public const SORTS = [
        'newest' => 'Newest',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ];

    public function index(Request $request, SearchServiceInterface $search)
    {
        // Only check "gte:min_price" when a min price was entered (the form sends empty values).
        $maxPriceRules = ['nullable', 'numeric', 'min:0', 'max:99999999.99'];
        if (is_numeric($request->query('min_price'))) {
            $maxPriceRules[] = 'gte:min_price';
        }

        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'max_price' => $maxPriceRules,
            'sort' => ['nullable', 'in:'.implode(',', array_keys(self::SORTS))],
        ], [
            'max_price.gte' => 'The maximum price must be greater than or equal to the minimum price.',
        ]);

        if ($validator->fails()) {
            // Go back to the plain search page. The errors show at the top and the form keeps the input.
            return redirect()->route('search.index')
                ->withErrors($validator)
                ->withInput($request->query());
        }

        $input = $validator->validated();
        $query = trim((string) ($input['q'] ?? ''));
        $filters = array_filter(
            collect($input)->only(['category_id', 'min_price', 'max_price', 'sort'])->all(),
            fn ($value) => $value !== null && $value !== ''
        );

        $products = $search->search($query, $filters);
        $categories = Category::orderBy('name')->get();
        $sorts = self::SORTS;

        return view('search::index', compact('products', 'query', 'filters', 'categories', 'sorts'));
    }
}
