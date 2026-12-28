<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordSetup
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->ajax() or $request->wantsJson() or $request->expectsJson() or $request->method() !== "GET" or $request->routeIs("media.*")) {
            return $next($request);
        }

        /** @var User */
        $user = $request->user();

        if (! $user->password && ! $request->routeIs("auth.page.password.setup")) {
            return redirect()->route("auth.page.password.setup");
        }

        // If the password is set up and they are trying to access the setup page, redirect them away
        if ($user->password and $request->routeIs("auth.page.password.setup")) {
            return redirect()->route("dashboard.page"); // Redirect to your authenticated home page
        }

        return $next($request);
    }
}
