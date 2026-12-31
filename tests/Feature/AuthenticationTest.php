<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create(["email" => "farmer@example.test"]);
});

it("renders the account pages and restricts profile access", function () {
    $this->get("/login")->assertInertia(fn (AssertableInertia $page) => $page->component("auth/Login"));
    $this->get("/password/recover")->assertInertia(fn (AssertableInertia $page) => $page->component("auth/RecoverPassword"));
    $this->getJson("/api/profile")->assertUnauthorized();
    $this->withToken($this->user->createToken("mobile")->plainTextToken)->getJson("/api/profile")
        ->assertJsonPath("user.id", $this->user->id)->assertJsonMissingPath("user.role")->assertJsonMissingPath("user.password")
        ->assertJsonMissingPath("timezones")->assertJsonMissingPath("user.timezone")->assertJsonMissingPath("user.locale")->assertJsonMissingPath("user.preferred_units");
});

it("logs in with email and signs out", function () {
    $token = $this->postJson("/api/login", ["identifier" => $this->user->email, "password" => "password", "device_name" => "mobile"])->assertOk()->json("token");
    $this->withToken($token)->getJson("/api/profile")->assertOk();
    $this->postJson("/api/logout")->assertOk();
    auth()->forgetGuards();
    $this->getJson("/api/profile")->assertUnauthorized();
});

it("rejects invalid credentials and inactive accounts", function () {
    $this->postJson("/api/login", ["identifier" => $this->user->email, "password" => "wrong"])->assertUnprocessable();
    $this->user->forceFill(["suspended_at" => now()])->save();
    $this->postJson("/api/login", ["identifier" => $this->user->email, "password" => "password"])->assertUnprocessable();
    $this->assertGuest("admin");
});

it("ends a suspended session and allows login again after reinstatement", function (): void {
    $this->withToken($this->user->createToken("mobile")->plainTextToken);
    $this->user->forceFill(["suspended_at" => now(), "phone" => "+2348000000011", "phone_verified_at" => now()])->save();
    $this->getJson("/api/profile")->assertUnauthorized();
    $this->assertGuest("admin");

    $credentials = ["identifier" => $this->user->phone, "password" => "password"];
    $this->postJson("/api/login", $credentials)->assertUnprocessable();
    $this->user->forceFill(["suspended_at" => null])->save();
    $this->postJson("/api/login", $credentials)->assertOk();
    expect($this->user->tokens()->exists())->toBeTrue();
});

it("rejects profile changes from a suspended session", function (): void {
    $this->user->forceFill(["suspended_at" => now()])->save();
    $this->withToken($this->user->createToken("mobile")->plainTextToken)->patchJson("/api/profile/update", ["suspended_at" => null])->assertUnauthorized();
    $this->assertGuest("admin");
    expect($this->user->refresh()->isSuspended())->toBeTrue();
});

it("blocks password recovery and outstanding reset links during suspension", function (): void {
    Notification::fake();
    $token = Password::broker("users")->createToken($this->user);
    $this->user->forceFill(["suspended_at" => now()])->save();

    $this->postJson("/api/password/recover", ["email" => $this->user->email])->assertOk();
    Notification::assertNothingSent();
    $this->postJson("/api/password/reset", [
        "email"                 => $this->user->email,
        "token"                 => $token,
        "password"              => "New-password-123",
        "password_confirmation" => "New-password-123",
    ])->assertJsonValidationErrors("token");
    expect(Hash::check("password", $this->user->refresh()->password))->toBeTrue();
});

it("requires verification for phone login", function () {
    $this->user->update(["phone" => "+2348000000011"]);
    $credentials = ["identifier" => $this->user->phone, "password" => "password"];
    $this->postJson("/api/login", $credentials)->assertUnprocessable();
    $this->user->forceFill(["phone_verified_at" => now()])->save();
    $this->postJson("/api/login", $credentials)->assertOk();
    expect($this->user->tokens()->exists())->toBeTrue();
});

it("sends a reset link without disclosing account existence and consumes it once", function () {
    Notification::fake();
    $response = $this->postJson("/api/password/recover", ["email" => $this->user->email])->assertOk();
    $this->postJson("/api/password/recover", ["email" => "missing@example.test"])->assertExactJson($response->json());
    $notification = Notification::sent($this->user, ResetPassword::class)->sole();
    $link         = $notification->toMail($this->user)->actionUrl;
    expect($link)->toStartWith(rtrim(config("app.frontend_url"), "/") . "/password/reset?")->toContain($notification->token);
    $payload = ["email" => $this->user->email, "token" => $notification->token, "password" => "New-password-123", "password_confirmation" => "New-password-123"];
    $this->postJson("/api/password/reset", ["token" => "wrong"] + $payload)->assertJsonValidationErrors("token");
    $this->postJson("/api/password/reset", $payload)->assertOk();
    expect(Hash::check($payload["password"], $this->user->refresh()->password))->toBeTrue();
    $this->postJson("/api/password/reset", $payload)->assertJsonValidationErrors("token");
});

it("rejects expired tokens and mismatched passwords", function () {
    $token   = Password::broker("users")->createToken($this->user);
    $payload = ["email" => $this->user->email, "token" => $token, "password" => "New-password-123"];
    $this->postJson("/api/password/reset", $payload)->assertJsonValidationErrors("password");
    $this->travel(61)->minutes();
    $this->postJson("/api/password/reset", $payload + ["password_confirmation" => $payload["password"]])->assertJsonValidationErrors("token");
});

it("only updates the authenticated profile and clears verification on a phone change", function () {
    $other = User::factory()->create();
    $this->user->forceFill(["phone" => "+2348000000011", "phone_verified_at" => now()])->save();
    $this->withToken($this->user->createToken("mobile")->plainTextToken)->patchJson("/api/profile/update", [
        "id"    => $other->id, "firstname" => "New", "lastname" => "name", "phone" => "+2348000000012",
        "email" => "changed@example.test", "suspended_at" => now()->toISOString(), "role" => "admin",
    ])->assertOk();
    expect($this->user->refresh()->fullname)->toBe("New name")
        ->and($this->user->phone_verified_at)->toBeNull()
        ->and($this->user->email)->toBe("farmer@example.test")
        ->and($this->user->getAttributes())->not->toHaveKey("role")
        ->and($this->user->suspended_at)->toBeNull()
        ->and($other->refresh()->fullname)->not->toBe("New name");
});
