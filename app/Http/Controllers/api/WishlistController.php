<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WishlistResource;
use App\Services\WishlistService;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function __construct(private WishlistService $service)
    {
    }

    public function index(Request $request)
    {
        $items = $this->service->getWishlist($request->user()->id);
        return WishlistResource::collection($items);
    }

    public function toggle(Request $request)
    {
        $request->validate(['product_id' => 'required|integer|exists:products,id']);

        $result = $this->service->toggle($request->user()->id, $request->product_id);

        return response()->json($result);
    }

    public function destroy(Request $request, int $productId)
    {
        $this->service->remove($request->user()->id, $productId);
        return response()->json(['message' => 'Removed from wishlist']);
    }
}
