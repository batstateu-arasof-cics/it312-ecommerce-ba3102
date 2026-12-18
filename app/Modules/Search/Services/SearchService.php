<?php

namespace App\Modules\Search\Services;

use App\Contracts\SearchServiceInterface;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SearchService implements SearchServiceInterface
{
    public function search(string $query, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $products = Product::active()->with('category');

        if ($query !== '') {
            $products->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            });
        }

        // Must 1: category filter (the category and its direct sub-categories)
        if (! empty($filters['category_id'])) {
            $category = Category::find($filters['category_id']);
            $products->whereIn('category_id', $category ? $category->selfAndChildIds() : [(int) $filters['category_id']]);
        }

        // Must 2: price range filter
        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $products->where('price', '>=', $filters['min_price']);
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $products->where('price', '<=', $filters['max_price']);
        }

        // TODO (Search team, Stretch): min_rating filter (use ReviewServiceInterface or join reviews once Reviews team merges)

        // Must 3: sorting (id is the tie-breaker so pages stay stable)
        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $products->orderBy('price')->orderByDesc('id'),
            'price_desc' => $products->orderByDesc('price')->orderByDesc('id'),
            default => $products->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $products->paginate($perPage)->withQueryString();
    }
}
