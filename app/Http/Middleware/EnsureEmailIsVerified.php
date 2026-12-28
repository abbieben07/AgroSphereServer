<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->method() !== "GET" or $request->routeIs("media.*")) {
            return $next($request);
        }

        /** @var User */
        $user = $request->user();

        if (!$user->hasVerifiedEmail() and !$request->routeIs("auth.page.email.verify.send")) {
            return redirect()->route("auth.page.email.verify.send");
        }

        if ($user->hasVerifiedEmail() and $request->routeIs("auth.page.email.verify.send")) {
            return redirect()->route("dashboard.page");
        }

        return $next($request);
    }
}
