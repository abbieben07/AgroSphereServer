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
    $this->get("/profile/update")->assertRedirectToRoute("login");
    $this->actingAs($this->user);
    $this->get("/profile")->assertInertia(fn (AssertableInertia $page) => $page->component("profile/Profile")->where("auth.user.id", $this->user->id)->where("auth.user.role", "farmer")->missing("auth.user.password"));
    $this->get("/profile/update")->assertInertia(fn (AssertableInertia $page) => $page->component("profile/Update")->missing("timezones")
        ->missing("auth.user.timezone")
        ->missing("auth.user.locale")
        ->missing("auth.user.preferred_units"));
});

it("logs in with email and signs out", function () {
    $this->post("/login", ["email" => $this->user->email, "password" => "password", "remember" => "1"])->assertRedirect("/profile");
    $this->assertAuthenticatedAs($this->user);
    $this->post("/logout")->assertRedirect();
    $this->assertGuest();
});

it("rejects invalid credentials and inactive accounts", function () {
    $this->postJson("/login", ["email" => $this->user->email, "password" => "wrong"])->assertUnprocessable();
    $this->user->forceFill(["suspended_at" => now()])->save();
    $this->postJson("/login", ["email" => $this->user->email, "password" => "password"])->assertUnprocessable();
    $this->assertGuest();
});

it("ends a suspended session and allows login again after reinstatement", function (): void {
    $this->actingAs($this->user);
    $this->user->forceFill(["suspended_at" => now(), "phone" => "+2348000000011", "phone_verified_at" => now()])->save();
    $this->get("/profile")->assertRedirectToRoute("login");
    $this->assertGuest();

    $credentials = ["email" => $this->user->phone, "password" => "password"];
    $this->postJson("/login", $credentials)->assertUnprocessable();
    $this->user->forceFill(["suspended_at" => null])->save();
    $this->postJson("/login", $credentials)->assertOk();
    $this->assertAuthenticatedAs($this->user);
});

it("rejects profile changes from a suspended session", function (): void {
    $this->user->forceFill(["suspended_at" => now()])->save();
    $this->actingAs($this->user)->patchJson("/profile/update", ["suspended_at" => null])->assertUnauthorized();
    $this->assertGuest();
    expect($this->user->refresh()->isSuspended())->toBeTrue();
});

it("blocks password recovery and outstanding reset links during suspension", function (): void {
    Notification::fake();
    $token = Password::createToken($this->user);
    $this->user->forceFill(["suspended_at" => now()])->save();

    $this->postJson("/password/recover", ["email" => $this->user->email])->assertOk();
    Notification::assertNothingSent();
    $this->postJson("/password/reset", [
        "email"                 => $this->user->email,
        "token"                 => $token,
        "password"              => "New-password-123",
        "password_confirmation" => "New-password-123",
    ])->assertJsonValidationErrors("token");
    expect(Hash::check("password", $this->user->refresh()->password))->toBeTrue();
});

it("requires verification for phone login", function () {
    $this->user->update(["phone" => "+2348000000011"]);
    $credentials = ["email" => $this->user->phone, "password" => "password"];
    $this->postJson("/login", $credentials)->assertUnprocessable();
    $this->user->forceFill(["phone_verified_at" => now()])->save();
    $this->postJson("/login", $credentials)->assertOk();
    $this->assertAuthenticatedAs($this->user);
});

it("sends a reset link without disclosing account existence and consumes it once", function () {
    Notification::fake();
    $response = $this->postJson("/password/recover", ["email" => $this->user->email])->assertOk();
    $this->postJson("/password/recover", ["email" => "missing@example.test"])->assertExactJson($response->json());
    $notification = Notification::sent($this->user, ResetPassword::class)->sole();
    $link         = $notification->toMail($this->user)->actionUrl;
    $this->get($link)->assertInertia(fn (AssertableInertia $page) => $page->component("auth/ResetPassword")->where("token", $notification->token));
    $payload = ["email" => $this->user->email, "token" => $notification->token, "password" => "New-password-123", "password_confirmation" => "New-password-123"];
    $this->postJson("/password/reset", ["token" => "wrong"] + $payload)->assertJsonValidationErrors("token");
    $this->post("/password/reset", $payload)->assertRedirectToRoute("login");
    expect(Hash::check($payload["password"], $this->user->refresh()->password))->toBeTrue();
    $this->postJson("/password/reset", $payload)->assertJsonValidationErrors("token");
});

it("rejects expired tokens and mismatched passwords", function () {
    $token   = Password::createToken($this->user);
    $payload = ["email" => $this->user->email, "token" => $token, "password" => "New-password-123"];
    $this->postJson("/password/reset", $payload)->assertJsonValidationErrors("password");
    $this->travel(61)->minutes();
    $this->postJson("/password/reset", $payload + ["password_confirmation" => $payload["password"]])->assertJsonValidationErrors("token");
});

it("only updates the authenticated profile and clears verification on a phone change", function () {
    $other = User::factory()->create();
    $this->user->forceFill(["phone" => "+2348000000011", "phone_verified_at" => now()])->save();
    $this->actingAs($this->user)->patch("/profile/update", [
        "id"    => $other->id, "firstname" => "New", "lastname" => "name", "phone" => "+2348000000012",
        "email" => "changed@example.test", "suspended_at" => now()->toISOString(), "role" => "admin",
    ])->assertRedirectToRoute("profile.page.single");
    expect($this->user->refresh()->fullname)->toBe("New name")
        ->and($this->user->phone_verified_at)->toBeNull()
        ->and($this->user->email)->toBe("farmer@example.test")
        ->and($this->user->role->value)->toBe("farmer")
        ->and($this->user->suspended_at)->toBeNull()
        ->and($other->refresh()->fullname)->not->toBe("New name");
});
