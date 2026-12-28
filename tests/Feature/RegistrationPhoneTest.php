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

it("binds the code to the normalized phone and expires verification", function (): void {
    Http::fake(["*" => Http::response(["code" => "ok"])]);
    $this->postJson("/register/code", ["phone" => "08031234567"])->assertExactJson(["sent" => true]);
    $sms = Http::recorded()->first()[0];
    expect($sms["to"])->toBe("2348031234567");
    preg_match("/[0-9]{6}/", $sms["sms"], $matches);
    $data = ["phone" => "+2348031234567", "code" => $matches[0]];
    $this->postJson("/register/verify", ["phone" => "08031234568"] + $data)->assertJsonValidationErrors("code");
    $this->postJson("/register/verify", $data)->assertOk();
    $this->postJson("/register/verify", $data)->assertJsonValidationErrors("code");

    $service = app(AuthService::class);
    expect($service->verifiedAt($data["phone"]))->not->toBeNull();
    expect(fn () => $service->verifiedAt("+2348031234568"))->toThrow(ValidationException::class);
    $this->travel(31)->minutes();
    expect(fn () => $service->verifiedAt($data["phone"]))->toThrow(ValidationException::class);
});

it("rejects expired codes and repeated guesses", function (bool $expire): void {
    Http::fake(["*" => Http::response(["code" => "ok"])]);
    $phone = ["phone" => "08031234567"];
    $this->postJson("/register/code", $phone)->assertOk();
    $this->postJson("/register/code", $phone)->assertJsonValidationErrors("phone");
    preg_match("/[0-9]{6}/", Http::recorded()->first()[0]["sms"], $matches);

    if ($expire) {
        $this->travel(6)->minutes();
    } else {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson("/register/verify", $phone + ["code" => "000000"])->assertJsonValidationErrors("code");
        }
    }

    $this->postJson("/register/verify", $phone + ["code" => $matches[0]])->assertJsonValidationErrors("code");
    expect(session("registration.verified_at"))->toBeNull();
})->with([true, false]);

it("does not issue a challenge when the SMS provider rejects delivery", function (): void {
    Http::fake(["*" => Http::response(["code" => "failed"])]);
    $this->postJson("/register/code", ["phone" => "08031234567"])->assertJsonValidationErrors("phone")->assertSessionMissing("registration");
});
