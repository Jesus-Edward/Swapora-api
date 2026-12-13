<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\GoogleLoginRequest;
use App\Http\Resources\UserResource;
use App\Services\GoogleTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly \App\Services\AuthService $authService) {}

    public function register(RegisterRequest $request)
    {
        $result = $this->authService->register( $request->validated(), $request->ip(), $request->userAgent());

        return response()->json([
            'message' => 'Account created successfully.',
            'data' => [
                'user' => UserResource::make($result['user'])->resolve($request),
                'token' => $result['token'],
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $result = $this->authService->login($request->validated(), $request->ip(), $request->userAgent());

        return response()->json([
            'message' => 'Login successful.',
            'data' => [
                'user' => UserResource::make($result['user'])->resolve($request),

                'token' => $result['token'],
                'token_type' => 'Bearer',
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json([
            'message' => 'Logged out successfully.',
        ], 204);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'User retrieved successfully.',
            'data' => [
                'user' => UserResource::make($request->user())->resolve($request),
            ],
        ]);
    }

    public function google(GoogleLoginRequest $request, GoogleTokenService $googleTokenService): JsonResponse {
        // Verify Google's ID token and retrieve trusted user details.
        $googleUser = $googleTokenService->verify($request->validated('id_token'));

        // Authenticate or register the Swapora user.
        $result = $this->authService->loginWithGoogle($googleUser, $request->ip(), $request->userAgent(), $request->device_name);

        return response()->json([
            'message' => 'Google login successful.',
            'data' => [
                'user' => UserResource::make($result['user'])->resolve($request),
                'token' => $result['token'],
                'token_type' => 'Bearer',
            ],
        ]);
    }
}
