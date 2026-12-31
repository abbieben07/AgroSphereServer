<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\User;
use App\Services\AdminService;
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
        Fortify::authenticateUsing(fn (Request $request) => app(AdminService::class)->login(
            $request->input(Fortify::username()), $request->input("password")
        ));

        ResetPassword::createUrlUsing(function (Admin|User $user, string $token): string {
            $parameters = ["email" => $user->getEmailForPasswordReset(), "token" => $token];

            return $user instanceof Admin
                ? route("auth.page.password.reset", $parameters)
                : rtrim(config("app.frontend_url"), "/") . "/password/reset?" . http_build_query($parameters);
        });

        RateLimiter::for("login", function (Request $request): array {
            $identifier = $request->input($request->routeIs("api.login") ? "email" : Fortify::username());
            $key        = $request->route()->getName() . "|" . $request->ip();

            return [
                Limit::perMinute(5)->by($key . "|" . strtolower(is_string($identifier) ? $identifier : "")),
                Limit::perMinute(30)->by($key),
            ];
        });

        RateLimiter::for("two-factor", fn (Request $request) => Limit::perMinute(5)->by($request->session()->get("login.id")));
    }
}
