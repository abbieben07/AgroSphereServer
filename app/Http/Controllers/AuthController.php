<?php

namespace App\Http\Controllers;

use App\Enums\User\GidType;
use App\Http\Requests\Auth\RecoverPasswordRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\RegistrationPhoneRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\AddressService;
use App\Services\AuthService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Response;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function registerPage(AddressService $addresses): Response
    {
        return inertia("auth/Register", ["gidTypes" => GidType::asSelectArray(), "states" => $addresses->states()]);
    }

    public function sendRegistrationCode(RegistrationPhoneRequest $request): JsonResponse
    {
        $this->authService->sendRegistrationCode($request->validated("phone"));

        return response()->json(["sent" => true]);
    }

    public function verifyRegistrationCode(RegistrationPhoneRequest $request): JsonResponse
    {
        $this->authService->verifyRegistrationCode($request->validated("phone"), $request->validated("code"));

        return response()->json(["verified" => true]);
    }

    public function register(RegisterRequest $request): JsonResponse|RedirectResponse
    {
        $user = $this->authService->register($request->fluentValidated(), $this->authService->verifiedAt($request->validated("phone")));
        $request->session()->forget("registration");

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return $request->expectsJson()
            ? response()->json(["user" => $user->toResource()], 201)
            : to_route("profile.page.single")->with("message", "Your farmer account has been created.");
    }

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
        $this->authService->recoverPassword($request->fluentValidated());

        $message = "If an account matches that email, we’ll send a password reset link.";

        return $request->expectsJson() ? response()->json(["action" => true, "message" => $message]) : to_route("auth.page.password.recover")->with("message", $message);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse|RedirectResponse
    {
        $this->authService->resetPassword($request->fluentValidated());

        return $request->expectsJson() ? response()->json(["action" => true]) : to_route("login")->with("message", "Password updated. Log in with your new password.");
    }
}
