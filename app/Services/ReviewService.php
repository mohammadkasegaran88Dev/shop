<?php

namespace App\Services;

use App\Models\Review;
use App\Repositories\ReviewRepository;

class ReviewService
{
    public function __construct(private ReviewRepository $repo)
    {
    }

    public function getProductReviews(int $productId)
    {
        return $this->repo->forProduct($productId);
    }

    public function addReview(int $userId, int $productId, array $data): Review
    {
        return $this->repo->create([
            'user_id' => $userId,
            'product_id' => $productId,
            'rating' => $data['rating'] ?? null,
            'body' => $data['body'],
            'parent_id' => $data['parent_id'] ?? null,
        ]);
    }

    public function replyToReview(int $userId, Review $parent, array $data): Review
    {
        return $this->repo->create([
            'user_id' => $userId,
            'product_id' => $parent->product_id,
            'body' => $data['body'],
            'parent_id' => $parent->id,
        ]);
    }

    public function update(Review $review, array $data): Review
    {
        return $this->repo->update($review, $data);
    }

    public function delete(Review $review): void
    {
        $this->repo->delete($review);
    }

    public function approve(Review $review): Review
    {
        return $this->repo->update($review, ['is_approved' => true]);
    }

    public function allForAdmin()
    {
        return $this->repo->allForAdmin();
    }

}
