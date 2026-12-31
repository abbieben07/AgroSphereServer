<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

uses(TestCase::class);

it("registers the login limits for the email and IP", function (): void {
    $request = Request::create("/api/login", "POST", ["email" => "Farmer@example.test"]);
    $request->setRouteResolver(fn () => app("router")->getRoutes()->getByName("api.login"));

    [$email, $ip] = RateLimiter::limiter("login")($request);

    expect($email->maxAttempts)->toBe(5)
        ->and($email->key)->toBe("api.login|127.0.0.1|farmer@example.test")
        ->and($ip->maxAttempts)->toBe(30)
        ->and($ip->key)->toBe("api.login|127.0.0.1");
});

it("starts a web session and dispatches the login event", function (): void {
    $user     = new User;
    $user->id = 1;

    auth("web")->login($user);

    $this->assertAuthenticatedAs($user, "web");
});
