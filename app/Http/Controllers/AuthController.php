<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\RecoverPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class AuthController extends Controller
{
    public function __construct(private AdminService $adminService) {}

    public function loginPage(): Response
    {
        return inertia("auth/Login");
    }

    public function recoverPasswordPage(): Response
    {
        return inertia("auth/RecoverPassword");
    }

    public function resetPasswordPage(Request $request): Response|RedirectResponse
    {
        if (! is_string($request->query("token")) || ! $request->filled("token") || ! is_string($request->query("email"))) {
            return to_route("auth.page.password.recover")->withErrors(["token" => "Request a new password reset link."]);
        }

        return inertia("auth/ResetPassword", $request->only("email", "token"));
    }

    public function recoverPassword(RecoverPasswordRequest $request): JsonResponse|RedirectResponse
    {
        $this->adminService->recoverPassword($request->fluentValidated());

        $message = "If an account matches that email, we’ll send a password reset link.";

        return $request->expectsJson() ? response()->json(["action" => true, "message" => $message]) : to_route("auth.page.password.recover")->with("message", $message);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse|RedirectResponse
    {
        $this->adminService->resetPassword($request->fluentValidated());

        return $request->expectsJson() ? response()->json(["action" => true]) : to_route("login")->with("message", "Password updated. Log in with your new password.");
    }
}
