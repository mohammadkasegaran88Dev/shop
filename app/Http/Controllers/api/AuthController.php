<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseApiController
{
    public function register(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            $token = $user->createToken(
                $request->userAgent() ?? 'nextjs-web'
            )->plainTextToken;

            return response()->json([
                'message' => 'User registered successfully.',
                'token' => $token,
                'user' => new UserResource($user),
            ], 201);
        } catch (\Throwable $th) {
            return $this->handleException($th);
        }

    }

    public function login(Request $request, CartService $cartService)
    {
        try {
            $credentials = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);

            $user = User::where('email', $credentials['email'])->first();

            if (!$user || !Hash::check($credentials['password'], $user->password)) {
                throw ValidationException::withMessages([
                    'email' => ['The provided credentials are incorrect.'],
                ]);
            }

            $user->tokens()->delete();

            $token = $user->createToken(
                $request->userAgent() ?? 'nextjs-web'
            )->plainTextToken;
            // $cartService->mergeOnLogin($request->session()->getId(), $user->id);

            return response()->json([
                'message' => 'Login successful.',
                'token' => $token,
                'user' => new UserResource($user),
            ]);


        } catch (\Throwable $th) {
            return $this->handleException($th);
        }
    }

    public function logout(Request $request)
    {
        try {
            $request->user()
                ->currentAccessToken()
                    ?->delete();

            return response()->json([
                'message' => 'Logout successful.',
            ]);
        } catch (\Throwable $th) {
            return $this->handleException($th);
        }
    }

    public function logoutAll(Request $request)
    {
        try {
            $request->user()
                ->tokens()
                ->delete();

            return response()->json([
                'message' => 'All sessions have been logged out.',
            ]);

        } catch (\Throwable $th) {
            return $this->handleException($th);
        }
    }

    public function me(Request $request)
    {
        try {
            return response()->json([
                'user' => new UserResource($request->user()),
            ]);


        } catch (\Throwable $th) {
            return $this->handleException($th);
        }
    }
}