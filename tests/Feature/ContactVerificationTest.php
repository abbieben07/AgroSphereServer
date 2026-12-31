<?php

use App\Models\User;
use App\Notifications\ContactVerificationCode;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

it("blocks profile access and contact substitution until the stored email is verified", function (): void {
    Notification::fake();
    $user    = User::factory()->unverified()->create(["phone" => "+2348031234567", "phone_verified_at" => now()]);
    $pending = $this->postJson("/api/login", ["identifier" => "08031234567", "password" => "password"])->assertJsonPath("verification_required", "email")->json("token");
    $this->withToken($pending)->getJson("/api/profile")->assertForbidden();
    $this->patchJson("/api/profile/update", ["phone" => null])->assertForbidden();
    $this->postJson("/api/profile/convert")->assertForbidden();
    $this->postJson("/api/verify-contact/code", ["email" => "other@example.test"])->assertJsonValidationErrors("email");
    Notification::assertNothingSent();
    $id           = $this->postJson("/api/verify-contact/code")->assertOk()->json("challenge_id");
    $notification = Notification::sent(new AnonymousNotifiable, ContactVerificationCode::class)->sole();
    Notification::assertSentOnDemand(ContactVerificationCode::class, fn ($mail, $channels, $recipient) => $recipient->routes["mail"] === $user->email);
    $this->postJson("/api/verify-contact", ["challenge_id" => $id, "code" => "000000"])->assertJsonValidationErrors("code");
    expect($user->refresh()->email_verified_at)->toBeNull();
    $token = $this->postJson("/api/verify-contact", ["challenge_id" => $id, "code" => $notification->code])->assertOk()->assertJsonPath("verification_required", null)->json("token");
    auth()->forgetGuards();
    $this->withToken($pending)->getJson("/api/profile")->assertUnauthorized();
    auth()->forgetGuards();
    $this->withToken($token)->getJson("/api/profile")->assertOk();
    $this->postJson("/api/logout")->assertOk();
    auth()->forgetGuards();
    $this->getJson("/api/profile")->assertUnauthorized();
    $this->postJson("/api/login", ["identifier" => $user->email, "password" => "password"])->assertOk()->assertJsonPath("verification_required", null);
});

it("keeps unverified email addresses out of password recovery", function (): void {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $this->postJson("/api/password/recover", ["email" => $user->email])->assertOk();
    Notification::assertNothingSent();
});

it("uses 123456 locally for email and keeps signup codes separate from login", function (): void {
    Notification::fake();
    $this->app->detectEnvironment(fn (): string => "local");
    $user    = User::factory()->unverified()->create();
    $service = app(AuthService::class);
    $data    = fluent(["channel" => "email", "email" => $user->email, "code" => "123456", "challenge_id" => $service->sendCode("email", $user->email)]);
    expect(fn () => $service->verifyContact($user, $data))->toThrow(ValidationException::class);
    expect($service->verifyRegistrationCode($data))->toHaveLength(64);
    $this->travel(61)->seconds();
    $data->challenge_id = $service->sendCode("email", $user->email, $user);
    $user->withAccessToken($user->createToken("test", ["verify-contact"])->accessToken);
    $service->verifyContact($user, $data);
    expect($user->refresh()->email_verified_at)->not->toBeNull();
    Notification::assertNothingSent();
});
