<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureContactsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || $user->isSuspended()) {
            return response()->json(["message" => "Unauthenticated."], 401);
        }

        if ($request->routeIs("api.logout", "api.contact.*") || ($request->routeIs("api.user") && $user->tokenCan("verify-contact"))) {
            return $next($request);
        }

        if ($user->pendingContact() || ! $user->tokenCan("farmer")) {
            return response()->json(["message" => "Complete verification or log in again.", "verification_required" => $user->pendingContact()], 403);
        }

        return $next($request);
    }
}
