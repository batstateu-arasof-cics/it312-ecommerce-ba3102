<?php

namespace App\Modules\Reviews\Services;

use App\Contracts\OrderServiceInterface;
use App\Contracts\ReviewServiceInterface;
use App\Modules\Reviews\Models\Review;
use Illuminate\Support\Collection;

class ReviewService implements ReviewServiceInterface
{
    public function __construct(
        private OrderServiceInterface $orderService
    ) {}

    public function getApprovedReviews(int $productId): Collection
    {
        return Review::with('user')
            ->where('product_id', $productId)
            ->where('is_approved', true)
            ->latest()
            ->get();
    }

    public function getAverageRating(int $productId): ?float
    {
        $average = Review::where('product_id', $productId)
            ->where('is_approved', true)
            ->avg('rating');

        return $average === null ? null : round((float) $average, 1);
    }

    public function getStarBreakdown(int $productId): array
    {
        $counts = Review::where('product_id', $productId)
            ->where('is_approved', true)
            ->selectRaw('rating, COUNT(*) as count')
            ->groupBy('rating')
            ->pluck('count', 'rating');

        $breakdown = [];
        for ($star = 5; $star >= 1; $star--) {
            $breakdown[$star] = (int) ($counts[$star] ?? 0);
        }

        return $breakdown;
    }

    public function canReview(int $userId, int $productId): bool
    {
        if (! $this->orderService->hasPurchased($userId, $productId)) {
            return false;
        }

        $alreadyReviewed = Review::where('user_id', $userId)
            ->where('product_id', $productId)
            ->exists();

        return ! $alreadyReviewed;
    }
}





