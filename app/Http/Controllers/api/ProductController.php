<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ProductFilterRequest;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use Illuminate\Http\Request;
class ProductController extends BaseApiController
{
    public function __construct(private ProductService $service)
    {
    }
    // public function index(Request $request)
    // {
    //     try {
    //         $products = $this->service->list($request->only(['category_id', 'search', 'per_page']));
    //         return ProductResource::collection($products);

    //     } catch (\Throwable $error) {
    //         return $this->handleException($error);

    //     }
    // }

    public function index(ProductFilterRequest $request)
    {
        $products = $this->service->search($request);

        return ProductResource::collection($products);
    }
    public function store(ProductRequest $request)
    {
        try {
            $product = $this->service->store($request->validated());
            return $this->successResponse(new ProductResource($product), 201);

        } catch (\Throwable $error) {
            return $this->handleException($error);
        }
    }

    public function show(int $id)
    {
        try {
            $product = $this->service->show($id);
            return $this->successResponse(new ProductResource($product->load(['images', 'attributes'])));
        } catch (\Throwable $error) {
            return $this->handleException($error);
        }
    }
    public function update(ProductRequest $request, int $id)
    {
        try {
            $product = $this->service->update($id, $request->validated());
            return $this->successResponse(new ProductResource($product));
        } catch (\Throwable $error) {
            return $this->handleException($error);
        }
    }
    public function destroy(int $id)
    {
        try {
            $this->service->destroy($id);
            return $this->successResponse(null, 204);

        } catch (\Throwable $error) {
            return $this->handleException($error);
        }
    }



}
