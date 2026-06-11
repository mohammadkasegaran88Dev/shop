<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;

class UserController extends BaseApiController
{
    public function __construct(protected UserService $service)
    {
    }

    public function index()
    {
        return UserResource::collection($this->service->all());
    }

    public function show(User $user)
    {
        return new UserResource($this->service->find($user));
    }

    public function store(UserRequest $request)
    {
        $user = $this->service->create($request->validated());
        return new UserResource($user);
    }

    public function update(UserRequest $request, User $user)
    {
        $user = $this->service->update($user, $request->validated());
        return new UserResource($user);
    }

    public function destroy(User $user)
    {
        $this->service->delete($user);
        return response()->json(['message' => 'User deleted'], 200);
    }
}
