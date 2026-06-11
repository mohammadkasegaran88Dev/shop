<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\Request;

class ReviewController extends BaseApiController
{
    public function __construct(private ReviewService $service)
    {
    }

    public function index(int $productId)
    {
        return $this->successResponse(
            ReviewResource::collection($this->service->getProductReviews($productId))
        );
    }

    public function store(ReviewRequest $request, int $productId)
    {
        $review = $this->service->addReview(
            $request->user()->id,
            $productId,
            $request->validated()
        );
        return $this->successResponse(new ReviewResource($review), 201);
    }

    public function reply(ReviewRequest $request, Review $review)
    {
        $reply = $this->service->replyToReview(
            $request->user()->id,
            $review,
            $request->validated()
        );
        return $this->successResponse(new ReviewResource($reply), 201);
    }

    public function update(ReviewRequest $request, Review $review)
    {
        $this->authorize('update', $review);
        return $this->successResponse(
            new ReviewResource($this->service->update($review, $request->validated()))
        );
    }

    public function destroy(Review $review)
    {
        $this->authorize('delete', $review);
        $this->service->delete($review);
        return $this->successResponse(null, 204);
    }
}
