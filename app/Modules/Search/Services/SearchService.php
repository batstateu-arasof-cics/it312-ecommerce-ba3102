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

        // Every word must match the name or the description, so "coffee barako" finds "Kapeng Barako".
        foreach ($this->keywords($query) as $word) {
            $like = '%'.$this->escapeLike($word).'%';

            $products->where(function ($q) use ($like) {
                $q->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$like]);
            });
        }

        // Category filter (includes sub-categories)
        if (! empty($filters['category_id'])) {
            $category = Category::find($filters['category_id']);
            $products->whereIn('category_id', $category ? $category->selfAndChildIds() : [(int) $filters['category_id']]);
        }

        // Price range filter
        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $products->where('price', '>=', $filters['min_price']);
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $products->where('price', '<=', $filters['max_price']);
        }

        // TODO (Search team, Stretch): min_rating filter (use ReviewServiceInterface or join reviews once Reviews team merges)

        // Sorting. The id breaks ties so the page order stays the same.
        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $products->orderBy('price')->orderByDesc('id'),
            'price_desc' => $products->orderByDesc('price')->orderByDesc('id'),
            default => $products->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $products->paginate($perPage)->withQueryString();
    }

    /** Split the search text into words (at most 5). */
    private function keywords(string $query): array
    {
        $words = preg_split('/\s+/', trim($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice($words, 0, 5);
    }

    /** Make % and _ in the search text match themselves instead of acting as wildcards. */
    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
