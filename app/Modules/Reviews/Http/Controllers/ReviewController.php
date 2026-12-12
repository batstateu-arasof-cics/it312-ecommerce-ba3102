<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(
        protected ReviewService $reviewService
    ) {}

    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reviewService->createReview(
            (int) $request->user()->id,
            $product->id,
            (int) $validated['rating'],
            $validated['comment'] ?? null
        );

        return back()->with('success', 'Review submitted.');
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reviewService->updateReview(
            $review,
            (int) $request->user()->id,
            (int) $validated['rating'],
            $validated['comment'] ?? null
        );

        return back()->with('success', 'Review updated.');
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        $this->reviewService->deleteReview($review, (int) $request->user()->id);

        return back()->with('success', 'Review deleted.');
    }
}
