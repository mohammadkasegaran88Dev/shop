<?php

namespace App\Http\Controllers\api;

use App\Http\Requests\ProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class ProfileController extends BaseApiController
{
    public function show(Request $request): JsonResponse
    {
        return $this->successResponse(new UserResource($request->user()));
    }

    public function update(ProfileRequest $request): JsonResponse
    {
        try {
            $request->user()->update($request->validated());
            return $this->successResponse(new UserResource($request->user()->fresh()));
        } catch (Throwable $e) {
            return $this->handleException($e);
        }
    }
}