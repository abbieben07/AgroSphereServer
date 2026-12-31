<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSecurity
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var ?User */
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->hasPasskeysEnabled()) {
            $link = route("profile.page.security.passkey.create");
            $request->session()->flash("type", "warning");
            $request->session()->flash("message", "Please setup a passkey for enhanced security. Click on this link");
            $request->session()->flash("action", $link);
            $request->session()->flash("label", "Passkey");
        }

        return $next($request);
    }
}
