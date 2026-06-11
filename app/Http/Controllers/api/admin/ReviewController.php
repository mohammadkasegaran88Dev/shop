<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use App\Services\ReviewService;

class ReviewController extends BaseApiController
{
    public function __construct(private ReviewService $service)
    {
    }

    public function index()
    {
        return $this->successResponse(
            ReviewResource::collection($this->service->allForAdmin())
        );
    }

    public function approve(Review $review)
    {
        return $this->successResponse(new ReviewResource($this->service->approve($review)));
    }

    public function destroy(Review $review)
    {
        $this->service->delete($review);
        return $this->successResponse(null, 204);
    }
}
