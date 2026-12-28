<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::authenticateUsing(fn (Request $request) => app(AuthService::class)->login(
            $request->input(Fortify::username()), $request->input("password")
        ));

        ResetPassword::createUrlUsing(fn (User $user, string $token) => route("auth.page.password.reset", [
            "email" => $user->getEmailForPasswordReset(),
            "token" => $token,
        ]));

        RateLimiter::for("login", fn (Request $request) => [
            Limit::perMinute(5)->by($request->string(Fortify::username())->lower() . "|" . $request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        RateLimiter::for("two-factor", fn (Request $request) => Limit::perMinute(5)->by($request->session()->get("login.id")));
    }
}
