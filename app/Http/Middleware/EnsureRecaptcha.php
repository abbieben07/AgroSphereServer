<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRecaptcha
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {

        $routes = [
            "auth.ajax.email.send",
            "*.skip",
            "user.ajax.password.send",
            "auth.ajax.activation",
        ];

        if ($request->method() === "GET" or $request->method() === "HEAD" or $request->method() === "OPTIONS" or $request->method() === "DELETE" or $request->has("draw") or $request->hasFile("file") or $request->routeIs(...$routes)) {
            return $next($request);
        }

        if (config("recaptcha")) {
            $request->validate(["recaptcha" => ["recaptcha"]]);
        }

        return $next($request);
    }
}
