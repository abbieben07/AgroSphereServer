<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->user        = User::factory()->create(["phone" => "+2348031234567", "phone_verified_at" => now()]);
    $this->credentials = ["email" => $this->user->email, "password" => "password"];
    $this->withCredentials()->withHeader("Origin", config("app.frontend_url"));
    $this->app->detectEnvironment(fn (): string => "local");
    $this->useCookies = function (TestResponse $response): void {
        auth()->forgetGuards();
        auth()->shouldUse("admin");
        $cookie = config("session.cookie");
        $this->withUnencryptedCookie($cookie, $response->getCookie($cookie, false)->getValue())
            ->withHeader("X-XSRF-TOKEN", $response->getCookie("XSRF-TOKEN", false)->getValue());
    };
});

it("authenticates the SPA with CSRF and a rotating session without issuing bearer tokens", function (): void {
    $this->postJson("/api/login", $this->credentials)->assertStatus(419);
    $csrf = $this->getJson("/sanctum/csrf-cookie")->assertNoContent()
        ->assertHeader("Access-Control-Allow-Credentials", "true")
        ->assertHeader("Access-Control-Allow-Origin", config("app.frontend_url"));
    ($this->useCookies)($csrf);
    $login = $this->postJson("/api/login", $this->credentials)->assertOk()
        ->assertJsonPath("user.id", $this->user->id)->assertJsonMissingPath("token")->assertJsonPath("verification_required", null);
    $cookie = config("session.cookie");
    expect($login->getCookie($cookie)->getValue())->not->toBe($csrf->getCookie($cookie)->getValue());
    ($this->useCookies)($login);
    $this->getJson("/api/user")->assertOk()->assertJsonPath("user.id", $this->user->id);
    $this->getJson("/api/profile")->assertOk();
    $this->assertGuest("admin");
    $logout = $this->postJson("/api/logout")->assertOk();
    ($this->useCookies)($logout);
    $this->getJson("/api/user")->assertUnauthorized();
    expect($this->user->tokens()->count())->toBe(0);
});

it("verifies both contacts in the SPA session and preserves mobile tokens", function (): void {
    $this->user->forceFill(["email_verified_at" => null, "phone_verified_at" => null])->save();
    $this->user->createToken("mobile", ["farmer"]);
    ($this->useCookies)($this->getJson("/sanctum/csrf-cookie"));
    ($this->useCookies)($this->postJson("/api/login", $this->credentials)->assertOk());
    foreach (["email" => "phone", "phone" => null] as $channel => $next) {
        $this->getJson("/api/user")->assertOk()->assertJsonPath("verification_required", $channel);
        $this->getJson("/api/profile")->assertForbidden();
        $id       = $this->postJson("/api/verify-contact/code")->assertOk()->json("challenge_id");
        $response = $this->postJson("/api/verify-contact", ["challenge_id" => $id, "code" => "123456"])
            ->assertOk()->assertJsonPath("verification_required", $next)->assertJsonMissingPath("token");
        ($this->useCookies)($response);
    }
    $this->getJson("/api/profile")->assertOk();
    $this->postJson("/api/logout")->assertOk();
    expect($this->user->tokens()->sole()->name)->toBe("mobile");
});

it("does not authenticate an admin cookie as a farmer", function (): void {
    $this->actingAs(Admin::factory()->create(), "admin")->getJson("/api/user")->assertUnauthorized();
});

it("rejects a stale SPA session after a password change", function (): void {
    ($this->useCookies)($this->getJson("/sanctum/csrf-cookie"));
    ($this->useCookies)($this->postJson("/api/login", $this->credentials)->assertOk());
    $this->user->update(["password" => "New-password-123"]);
    $this->getJson("/api/user")->assertUnauthorized();
});

it("does not accept cookies from an unrelated origin", function (): void {
    ($this->useCookies)($this->getJson("/sanctum/csrf-cookie"));
    ($this->useCookies)($this->postJson("/api/login", $this->credentials)->assertOk());
    $this->app["session"]->forgetDrivers();
    $this->app->forgetInstance("session.store");
    $this->withHeader("Origin", "https://unrelated.example")->getJson("/api/user")
        ->assertUnauthorized()->assertHeaderMissing("Access-Control-Allow-Origin");
});
