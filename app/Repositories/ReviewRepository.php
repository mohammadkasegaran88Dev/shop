<?php

namespace App\Repositories;

use App\Models\Review;

class ReviewRepository
{
    public function forProduct(int $productId)
    {
        return Review::with(['user', 'replies.user'])
            ->whereNull('parent_id')
            ->approved()
            ->where('product_id', $productId)
            ->latest()
            ->get();
    }

    public function create(array $data): Review
    {
        return Review::create($data);
    }

    public function find(int $id): Review
    {
        return Review::findOrFail($id);
    }

    public function update(Review $review, array $data): Review
    {
        $review->update($data);
        return $review->fresh();
    }

    public function delete(Review $review): void
    {
        $review->delete();
    }

    public function allForAdmin()
    {
        return Review::with(['user', 'product'])->latest()->get();
    }
}
