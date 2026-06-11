<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends BaseApiController
{
    public function __construct(private CategoryService $service)
    {
    }

    public function index(): JsonResponse
    {
        return $this->successResponse(CategoryResource::collection($this->service->all()));

    }

    public function show(int $id)
    {
        return $this->successResponse(new CategoryResource($this->service->find($id)));
    }
    public function store(CategoryRequest $request): JsonResponse
    {
        try {
            return $this->successResponse(new CategoryResource($this->service->create($request->validated())), 201);

        } catch (\Throwable $error) {
            return $this->handleException($error);
        }
    }
    public function update(int $id, CategoryRequest $request): JsonResponse
    {
        return $this->successResponse(new CategoryResource($this->service->update($id, $request->validated())));
    }
    public function destroy(int $id): JsonResponse
    {
        $this->service->delete($id);
        return $this->successResponse(null, 204);
    }
}
