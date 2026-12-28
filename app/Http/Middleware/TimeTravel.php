<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class TimeTravel
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->environment("production") && $request->hasHeader("time-travel") && ! empty($request->header("time-travel"))) {
            Carbon::setTestNow(Carbon::parse($request->header("time-travel")));
        }

        return $next($request);
    }
}
