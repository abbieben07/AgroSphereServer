<?php

use App\Enums\AccountStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->user        = User::factory()->create(["email" => "farmer@example.test"]);
    $this->credentials = ["email" => "Farmer@example.test", "password" => "password"];
});

it("restores a web login through the Sanctum session", function (): void {
    $this->app->detectEnvironment(fn (): string => "local");
    config(["sanctum.stateful" => ["web.agro.local"]]);
    $this->withCredentials()->withHeader("Origin", "https://web.agro.local");
    $cookie = config("session.cookie");
    $csrf   = $this->getJson("/sanctum/csrf-cookie")->assertNoContent();
    $login  = $this->withUnencryptedCookie($cookie, $csrf->getCookie($cookie, false)->getValue())
        ->withHeader("X-XSRF-TOKEN", $csrf->getCookie("XSRF-TOKEN", false)->getValue())
        ->postJson("/api/login", $this->credentials + ["channel" => "web", "device" => "Browser"])
        ->assertOk()->assertJsonPath("user.id", $this->user->id)->assertJsonMissingPath("token");
    $this->assertAuthenticatedAs($this->user, "web");
    $this->assertGuest("admin");
    expect($this->user->tokens()->count())->toBe(0);
    auth()->forgetGuards();
    $this->withUnencryptedCookie($cookie, $login->getCookie($cookie, false)->getValue())
        ->getJson("/api/user")->assertOk()->assertJsonPath("user.id", $this->user->id)
        ->assertJsonPath("user.farmer_type", null)->assertJsonPath("verification_required", null);
});

it("returns a usable bearer token for a mobile login", function (): void {
    $this->user->update(["phone" => "+2348031234567"]);
    $login = $this->postJson("/api/login", $this->credentials + ["channel" => "mobile", "device" => "Phone"])
        ->assertOk()->assertJsonPath("verification_required", "phone")->assertJsonMissingPath("user.password");
    $this->assertGuest("web");
    expect($login->json("token"))->toBeString()
        ->and($this->user->tokens()->sole()->abilities)->toBe(["verify-contact"]);
    auth()->forgetGuards();
    $this->withToken($login->json("token"))->getJson("/api/user")->assertOk()->assertJsonPath("user.id", $this->user->id);
});

it("rejects invalid credentials and inactive users", function (string $email, string $password, AccountStatus $status): void {
    $this->user->forceFill(["status" => $status])->save();
    $this->postJson("/api/login", ["email" => $email, "password" => $password, "channel" => "mobile", "device" => "Phone"])
        ->assertUnprocessable()->assertJsonValidationErrors(["email" => "The email or password is incorrect"]);
    expect($this->user->tokens()->count())->toBe(0);
})->with([
    ["unknown@example.test", "password", AccountStatus::ACTIVE],
    ["farmer@example.test", "incorrect", AccountStatus::ACTIVE],
    ["farmer@example.test", "password", AccountStatus::SUSPENDED],
    ["farmer@example.test", "password", AccountStatus::CLOSED],
]);

it("issues a farmer token for a verified mobile user with a completed profile", function (): void {
    $this->user->update(["gid_type" => "nin", "gid" => "00123456789"]);
    $this->postJson("/api/login", $this->credentials + ["channel" => "mobile", "device" => "Phone"])
        ->assertOk()->assertJsonPath("user.farmer_type", "individual")->assertJsonMissingPath("user.gid");
    expect($this->user->tokens()->sole()->abilities)->toBe(["farmer"]);
});

it("requires a device name for mobile tokens", function (): void {
    $this->postJson("/api/login", $this->credentials + ["channel" => "mobile"])
        ->assertUnprocessable()->assertJsonValidationErrors("device");
    expect($this->user->tokens()->count())->toBe(0);
});
