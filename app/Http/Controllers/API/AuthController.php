<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\Auth\LoginRequest;
use App\Http\Requests\API\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $this->authService->register($request->fluentValidated());

        return response()->json(status: 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->authService->login($request->fluentValidated());

        $token = $this->authService->access($user, $request->channel, $request->device, $request->remember);

        return response()->json([
            "user"  => $user->toResource(),
            "token" => $token,
        ]);
    }

    public function user(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            "user" => $user->toResource(),
        ]);
    }

    public function sendVerifyEmail(): JsonResponse
    {
        $this->authService->sendEmailVerificationCode();

        return response()->json([
            "status" => "successful",
        ]);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        $request->validate([
            "code" => ["required", "string", "size:6"],
        ]);

        $user =  $this->authService->markEmailAsVerified($request->code);

        return response()->json([
            "user"=> $user->toResource(),
        ]);
    }

    public function sendVerifyPhone(): JsonResponse
    {
        $this->authService->sendPhoneVerificationCode();

        return response()->json([
            "status" => true,
        ]);
    }

    public function verifyPhone(Request $request): JsonResponse
    {
        $request->validate([
            "code" => ["required", "string", "size:6"],
        ]);

        $user = $this->authService->markPhoneAsVerified($request->code);

        return response()->json([
            "user"=> $user->toResource(),
        ]);
    }
}
