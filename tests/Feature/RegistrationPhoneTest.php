<?php

use App\Services\AuthService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\PresenceVerifierInterface;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    config(["termii.api_key" => "test", "termii.from" => "Test"]);
    $presence = Mockery::mock(PresenceVerifierInterface::class);
    $presence->shouldReceive("getCount")->andReturn(0);
    Validator::setPresenceVerifier($presence);
    Http::preventStrayRequests();
});

it("uses 123456 for local registration without sending an SMS", function (): void {
    $this->app->detectEnvironment(fn (): string => "local");
    Http::fake();
    $service = app(AuthService::class);
    $phone   = "+2348031234567";

    $data = fluent(["phone" => $phone, "challenge_id" => $service->sendCode("phone", $phone), "code" => "654321"]);
    expect(fn () => $service->verifyRegistrationCode($data))->toThrow(ValidationException::class);
    $data->code = "123456";
    expect($service->verifyRegistrationCode($data))->toHaveLength(64);
    Http::assertNothingSent();
});

it("binds the code to the normalized phone and expires verification", function (): void {
    Http::fake(["*" => Http::response(["code" => "ok"])]);
    $id  = $this->postJson("/api/register/code", ["phone" => "08031234567"])->assertOk()->json("challenge_id");
    $sms = Http::recorded()->first()[0];
    expect($sms["to"])->toBe("2348031234567");
    preg_match("/[0-9]{6}/", $sms["sms"], $matches);
    $data = ["challenge_id" => $id, "phone" => "+2348031234567", "code" => $matches[0]];
    $this->postJson("/api/register/verify", ["phone" => "08031234568"] + $data)->assertJsonValidationErrors("code");
    $token = $this->postJson("/api/register/verify", $data)->assertOk()->json("verification_token");
    $this->postJson("/api/register/verify", $data)->assertJsonValidationErrors("code");

    $details = fluent(["phone" => "08031234568", "verification_token" => $token]);
    expect(fn () => app(AuthService::class)->completeRegistration($details))->toThrow(ValidationException::class);
    $this->travel(31)->minutes();
    $details->phone = $data["phone"];
    expect(fn () => app(AuthService::class)->completeRegistration($details))->toThrow(ValidationException::class);
});

it("rejects expired codes and repeated guesses", function (bool $expire): void {
    Http::fake(["*" => Http::response(["code" => "ok"])]);
    $phone = ["phone" => "08031234567"];
    $id    = $this->postJson("/api/register/code", $phone)->assertOk()->json("challenge_id");
    $this->postJson("/api/register/code", $phone)->assertJsonValidationErrors("phone");
    preg_match("/[0-9]{6}/", Http::recorded()->first()[0]["sms"], $matches);

    if ($expire) {
        $this->travel(6)->minutes();
    } else {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson("/api/register/verify", $phone + ["challenge_id" => $id, "code" => "000000"])->assertJsonValidationErrors("code");
        }
    }

    $this->postJson("/api/register/verify", $phone + ["challenge_id" => $id, "code" => $matches[0]])->assertJsonValidationErrors("code");

})->with([true, false]);

it("does not issue a challenge when the SMS provider rejects delivery", function (): void {
    Http::fake(["*" => Http::response(["code" => "failed"])]);
    $this->postJson("/api/register/code", ["phone" => "08031234567"])->assertJsonValidationErrors("phone")->assertJsonMissingPath("challenge_id");
});
