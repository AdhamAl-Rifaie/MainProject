<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Services\AuthService;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\AccountResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'User registered successfully',
            'user' => AccountResource::make($result['user']),
            'token' => $result['token'],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Login successful',
            'user' => AccountResource::make($result['user']),
            'token' => $result['token'],
        ]);
    }

    public function currentUser(Request $request): JsonResponse
    {
        return response()->json(['status' => true, 'user' => AccountResource::make($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json([
            'status' => true,
            'message' => 'Logout successful',
        ]);
    }

    public function tokens(Request $request): JsonResponse
    {
        return response()->json([
            'tokens' => $this->authService->tokens($request->user()),
        ]);
    }

    public function revokeToken(Request $request, string $token): Response
    {
        $id = filter_var($token, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);
        $this->authService->revokeToken($request->user(), $id);

        return response()->noContent();
    }

    public function revokeAllTokens(Request $request): Response
    {
        $this->authService->revokeAllTokens($request->user());

        return response()->noContent();
    }
}
