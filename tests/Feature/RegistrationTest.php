<?php

use App\Enums\User\Type;
use App\Models\Organization;
use App\Models\State;
use App\Models\User;
use App\Notifications\ContactVerificationCode;
use App\Services\AuthService;
use App\Services\OrganizationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    $this->withoutVite();
    $state         = State::create(["code" => "TEST", "label" => "Test state"]);
    $area          = $state->areas()->create(["code" => "LOCAL", "label" => "Test district"]);
    $location      = ["city" => "Test city", "area_id" => $area->id, "state_id" => $state->id];
    $this->details = [
        "farmer_type"           => "individual",
        "firstname"             => "Ada",
        "lastname"              => "Test",
        "phone"                 => "08031234567",
        "email"                 => "Example@Example.test",
        "address"               => ["street" => "Test home address"] + $location,
        "gid_type"              => "nin",
        "gid"                   => "00123456789",
        "password"              => "Test-password-123",
        "password_confirmation" => "Test-password-123",
    ];
    $this->organizationRecord = [
        "title"   => "Test Growers",
        "cac"     => "rc10009",
        "email"   => "growers@example.test",
        "phone"   => "+2348031234568",
    ];
    $this->organization = $this->organizationRecord + [
        "address" => ["street" => "Test business address"] + $location,
    ];
});

it("returns the farmer onboarding options", function (): void {
    $this->getJson(route("api.onboarding"))->assertOk()->assertJsonCount(4, "gid_types")
        ->assertJsonCount(2, "farmer_types")->assertJsonStructure(["states" => ["*" => ["id", "code", "label", "areas"]]])
        ->assertJsonPath("gid_types.0.value", "nin")->assertJsonPath("gid_types.1.value", "dln")
        ->assertJsonPath("gid_types.2.value", "vin")->assertJsonPath("gid_types.3.value", "ipn");
});

it("requires verification even if a registration supplies its own timestamp", function (): void {
    $this->postJson("/api/register", ["phone_verified_at" => now()] + $this->details)->assertJsonValidationErrors("verification_token");
    $this->assertGuest();
});

it("creates an individual farmer and protects their government ID", function () {
    config(["termii.api_key" => "test", "termii.from" => "Test"]);
    Http::fake(["*" => Http::response(["code" => "ok"])]);
    $phone                 = ["phone" => "+2348031234567"];
    $phone["challenge_id"] = $this->postJson("/api/register/code", $phone)->assertOk()->json("challenge_id");
    $sms                   = Http::recorded()->first()[0];
    expect($sms["to"])->toBe("2348031234567");
    preg_match("/[0-9]{6}/", $sms["sms"], $matches);
    $this->details["verification_token"] = $this->postJson("/api/register/verify", $phone + ["code" => $matches[0]])->assertOk()->json("verification_token");
    $this->postJson("/api/register/verify", $phone + ["code" => $matches[0]])->assertJsonValidationErrors("code");
    $this->postJson("/api/register", ["phone" => "08031234568"] + $this->details)->assertJsonValidationErrors("verification_token");
    $this->postJson(route("api.register"), $this->details)->assertCreated()->assertJsonPath("verification_required", "email");
    $user = User::whereEmail("example@example.test")->sole();
    $this->assertGuest();
    expect($user->email_verified_at)->toBeNull();
    Notification::fake();
    $pending      = $this->postJson("/api/login", ["identifier" => $user->phone, "password" => $this->details["password"]])->assertOk()->json("token");
    $id           = $this->withToken($pending)->postJson("/api/verify-contact/code")->assertOk()->json("challenge_id");
    $notification = Notification::sent(new AnonymousNotifiable, ContactVerificationCode::class)->sole();
    $token        = $this->postJson("/api/verify-contact", ["challenge_id" => $id, "code" => $notification->code])->assertOk()->json("token");
    auth()->forgetGuards();
    $this->withToken($token);
    expect($user->refresh()->email_verified_at)->not->toBeNull();
    $this->assertGuest("admin");

    expect($user->farmer_type)->toBe(Type::INDIVIDUAL)
        ->and($user->getAttributes())->not->toHaveKey("role")
        ->and($user->fullname)->toBe("Ada Test")
        ->and($user->phone_verified_at)->not->toBeNull()
        ->and($user->phone)->toBe("+2348031234567")
        ->and($user->gid)->toBe($this->details["gid"])
        ->and($user->getRawOriginal("gid"))->not->toBe($user->gid)
        ->and($user->address->street)->toBe("Test home address")
        ->and($user->address->area->state->is($user->address->state))->toBeTrue()
        ->and($user->toArray())->not->toHaveKey("gid")
        ->and(Hash::check($this->details["password"], $user->password))->toBeTrue()
        ->and($user->organization)->toBeNull()
        ->and($user->organizations)->toBeEmpty();

    $this->getJson("/api/profile")
        ->assertJsonPath("address.street", "Test home address")->assertJsonPath("address.area", "Test district")
        ->assertJsonPath("user.firstname", "Ada")->assertJsonMissingPath("user.role")
        ->assertJsonPath("user.farmer_type", "individual")->assertJsonPath("can_convert", true)
        ->assertJsonMissingPath("user.gid")->assertJsonMissingPath("user.address")->assertJsonCount(0, "organizations");
});

it("links the registered organisation to its contact person", function () {
    Notification::fake();
    $email                       = ["channel" => "email", "email" => $this->details["email"]];
    $id                          = $this->postJson("/api/register/code", $email)->assertOk()->json("challenge_id");
    $notification                = Notification::sent(new AnonymousNotifiable, ContactVerificationCode::class)->sole();
    $email["verification_token"] = $this->postJson("/api/register/verify", $email + ["challenge_id" => $id, "code" => $notification->code])->assertOk()->json("verification_token");
    $this->postJson("/api/register", ["email" => "another@example.test"] + $email + $this->details)->assertJsonValidationErrors("verification_token");
    $this->postJson("/api/register", ["farmer_type" => "organizational", "organization" => $this->organization] + $email + $this->details)
        ->assertCreated()->assertJsonPath("user.farmer_type", "organizational")->assertJsonMissingPath("user.role")->assertJsonMissingPath("user.gid");

    $this->assertGuest();
    $user = User::whereEmail("example@example.test")->sole();
    expect($user->email_verified_at)->not->toBeNull()->and($user->phone_verified_at)->toBeNull();
    $pending = $this->postJson("/api/login", ["identifier" => $user->email, "password" => $this->details["password"]])->assertOk()->json("token");
    config(["termii.api_key" => "test", "termii.from" => "Test"]);
    Http::fake(["*" => Http::response(["code" => "ok"])]);
    $id = $this->withToken($pending)->postJson("/api/verify-contact/code")->assertOk()->json("challenge_id");
    preg_match("/[0-9]{6}/", Http::recorded()->first()[0]["sms"], $matches);
    $token = $this->postJson("/api/verify-contact", ["challenge_id" => $id, "code" => $matches[0]])->assertOk()->json("token");
    auth()->forgetGuards();
    $this->withToken($token);
    expect($user->refresh()->phone_verified_at)->not->toBeNull();
    $user->load("organizations");
    expect($user->farmer_type)->toBe(Type::ORGANIZATIONAL)
        ->and($user->organization->cac)->toBe("RC10009")
        ->and($user->organizations()->sole()->users()->sole()->is($user))->toBeTrue()
        ->and($user->organizations()->sole()->address->street)->toBe("Test business address")
        ->and($user->address->street)->toBe("Test home address");

    $this->getJson("/api/profile")
        ->assertJsonPath("user.farmer_type", "organizational")->assertJsonPath("can_convert", false)
        ->assertJsonPath("organizations.0.address.street", "Test business address")->assertJsonCount(1, "organizations")->assertJsonPath("organizations.0.cac", "RC10009")->assertJsonPath("organizations.0.title", "Test Growers");
});

it("rejects inconsistent or incomplete registration without creating an account", function ($change, $error) {
    $this->postJson("/api/register", $change + $this->details)->assertJsonValidationErrors($error);
    $this->assertGuest();
    expect(User::whereEmail("example@example.test")->exists())->toBeFalse();
})->with([
    [["organization_id" => "another-organization"], "organization_id"],
    [["role" => "admin"], "role"],
    [["farmer_type" => "manager"], "farmer_type"],
    [["farmer_type" => "organizational"], "organization.title"],
    [["organization" => ["title" => "Unexpected"]], "organization"],
    [["gid_type" => "other"], "gid_type"],
    [["gid" => "123"], "gid"],
    [["phone" => "invalid"], "phone"],
    [["password_confirmation" => "wrong"], "password"],
]);

it("rejects duplicate registration numbers and equivalent phone numbers", function () {
    User::factory()->create(["phone" => "+2348031234567"]);
    Organization::create(["cac" => "RC10009"] + $this->organizationRecord);

    $this->postJson("/api/register", ["farmer_type" => "organizational", "organization" => $this->organization] + $this->details)
        ->assertJsonValidationErrors(["organization.cac", "phone"]);
    expect(Organization::where("cac", "RC10009")->count())->toBe(1);
});

it("keeps identity fields out of flashed input after a validation error", function () {
    $this->postJson("/api/register", [
        "farmer_type"           => "organizational",
        "organization"          => $this->organization,
        "password_confirmation" => "mismatch",
    ] + $this->details)->assertJsonValidationErrors("password");

    expect(session()->getOldInput())->not->toHaveKeys(["gid", "address", "organization", "password", "password_confirmation"]);
});

it("rolls back the farmer if the organisation cannot be saved", function () {
    Organization::create($this->organizationRecord);
    $data = fluent(["farmer_type" => "organizational", "organization" => $this->organization] + $this->details);

    expect(fn () => app(AuthService::class)->register($data))->toThrow(UniqueConstraintViolationException::class);
    expect(User::whereEmail($this->details["email"])->exists())->toBeFalse();
    $this->assertDatabaseMissing("addresses", ["street" => "Test business address"]);
});

it("persists the selected government ID code", function (string $code, string $number) {
    Notification::fake();
    $email                               = ["channel" => "email", "email" => $this->details["email"]];
    $id                                  = $this->postJson("/api/register/code", $email)->assertOk()->json("challenge_id");
    $notification                        = Notification::sent(new AnonymousNotifiable, ContactVerificationCode::class)->sole();
    $this->details["channel"]            = "email";
    $this->details["verification_token"] = $this->postJson("/api/register/verify", $email + ["challenge_id" => $id, "code" => $notification->code])->assertOk()->json("verification_token");
    $this->postJson("/api/register", ["gid_type" => $code, "gid" => $number] + $this->details)->assertCreated()->assertJsonPath("user.farmer_type", "individual");
    $user = User::whereEmail("example@example.test")->sole();

    expect($user->getRawOriginal("gid_type"))->toBe($code)
        ->and($user->gid_type->value)->toBe($code)
        ->and($user->gid)->toBe($number);
})->with([
    ["nin", "00123456789"],
    ["dln", "TESTDL001"],
    ["vin", "TESTVIN001"],
    ["ipn", "TESTIP001"],
]);

it("allows several users in one organisation and rejects a second organisation from either side", function () {
    $first       = User::factory()->create();
    $second      = User::factory()->create();
    $growers     = Organization::create($this->organizationRecord);
    $cooperative = Organization::create(["title" => "Farm Cooperative", "cac" => "RC10010"]);

    $first->organizations()->attach($growers);
    $growers->users()->attach($second);

    expect(fn () => DB::transaction(fn () => $first->organizations()->attach($cooperative)))->toThrow(UniqueConstraintViolationException::class);
    expect(fn () => DB::transaction(fn () => $cooperative->users()->attach($second)))->toThrow(UniqueConstraintViolationException::class);

    expect($growers->users()->count())->toBe(2)
        ->and($cooperative->users()->exists())->toBeFalse()
        ->and($first->organizations()->sole()->is($growers))->toBeTrue();

    $first->organizations()->detach($growers);
    expect($first->organizations()->exists())->toBeFalse();
    $cooperative->users()->attach($first);
    expect($growers->users()->sole()->is($second))->toBeTrue()
        ->and($first->organizations()->sole()->is($cooperative))->toBeTrue();

    $cooperative->delete();
    expect($first->organizations()->exists())->toBeFalse();
    $second->delete();
    expect($growers->refresh()->users()->exists())->toBeFalse();
});

it("rejects registration of a second organisation before saving it", function (): void {
    $user = User::factory()->create(["phone" => "+2348031234567", "phone_verified_at" => now()]);
    $user->organizations()->attach(Organization::create($this->organizationRecord));

    $this->actingAs($user->refresh(), "web")->postJson("/api/organization/create", ["cac" => "RC-1234567"] + $this->organization)
        ->assertForbidden();

    expect(Organization::where("cac", "RC-1234567")->exists())->toBeFalse();
});

it("rejects duplicate organisation links", function () {
    $user         = User::factory()->create();
    $organization = Organization::create($this->organizationRecord);
    $user->organizations()->attach($organization);
    $organization->users()->attach($user);
})->throws(UniqueConstraintViolationException::class);

it("requires a password, informed consent and an unused CAC before conversion", function () {
    $user = app(AuthService::class)->register(fluent($this->details));
    $user->forceFill(["email_verified_at" => now(), "phone_verified_at" => now()])->save();
    Organization::create(["cac" => "RC10009"] + $this->organizationRecord);
    $this->withToken($user->createToken("mobile")->plainTextToken)->postJson(route("api.profile.convert"), ["current_password" => "wrong", ...$this->organization])
        ->assertUnprocessable()->assertJsonValidationErrors(["current_password", "confirmation", "cac"]);
    expect($user->refresh()->farmer_type)->toBe(Type::INDIVIDUAL)
        ->and($user->organizations)->toBeEmpty();
});

it("prevents conversion by an existing organisation member", function () {
    $user = app(AuthService::class)->register(fluent($this->details));
    $user->forceFill(["email_verified_at" => now(), "phone_verified_at" => now()])->save();
    $user->organizations()->attach(Organization::create($this->organizationRecord));
    expect($user->refresh()->farmer_type)->toBe(Type::ORGANIZATIONAL);
    $this->withToken($user->createToken("mobile")->plainTextToken)->getJson("/api/profile")
        ->assertJsonPath("user.farmer_type", "organizational")
        ->assertJsonPath("can_convert", false)
        ->assertJsonCount(1, "organizations");
    $this->postJson(route("api.profile.convert"))->assertForbidden();
});

it("prevents restoring an individual profile after organisational registration", function () {
    $user = app(AuthService::class)->register(fluent(["farmer_type" => "organizational", "organization" => $this->organization] + $this->details));
    $user->organizations()->detach();
    expect($user->refresh()->farmer_type)->toBeNull()
        ->and($user->canConvertToOrganization())->toBeFalse();
});

it("derives farmer type from membership without storing a user column", function () {
    $user = User::factory()->create();
    expect(Schema::hasColumn("users", "farmer_type"))->toBeFalse()
        ->and($user->farmer_type)->toBeNull();

    $organization = Organization::create($this->organizationRecord);
    $user->organizations()->attach($organization);
    expect($user->farmer_type)->toBe(Type::ORGANIZATIONAL);
    $user->organizations()->detach($organization);
    expect($user->farmer_type)->toBeNull();
});

it("registers a web account, verifies both contacts and completes setup once", function (string $type): void {
    $this->app->detectEnvironment(fn (): string => "local");
    Notification::fake();
    Http::preventStrayRequests();
    $account  = array_intersect_key($this->details, array_flip(["firstname", "lastname", "email", "phone", "password", "password_confirmation"]));
    $profile  = ["farmer_type" => $type] + array_diff_key($this->details, $account);
    $endpoint = route("api.profile.setup");
    if ($type === "organizational") {
        $endpoint = route("api.organization.create");
        $profile  = ["cac" => "RC-1234567"] + $this->organization;
    }

    $this->postJson("/api/register", $account)->assertCreated()->assertJsonMissingPath("token");
    $user = User::whereEmail("example@example.test")->sole();
    expect($user->gid)->toBeNull()->and($user->address)->toBeNull();
    $this->postJson($endpoint, $profile)->assertUnauthorized();

    $this->postJson("/api/login", [
        "email"    => $account["email"],
        "password" => $account["password"],
        "channel"  => "web",
        "device"   => "Browser",
    ])->assertOk()->assertJsonPath("user.email", "example@example.test")->assertJsonPath("user.phone", "+2348031234567")
        ->assertJsonPath("user.type", null)->assertJsonPath("user.email_verified_at", null)
        ->assertJsonPath("user.phone_verified_at", null)->assertJsonMissingPath("user.password");
    $this->assertAuthenticatedAs($user, "web");

    foreach (["email", "phone"] as $contact) {
        auth()->forgetGuards();
        $this->postJson($endpoint, $profile)->assertForbidden();
        $this->postJson("/api/verify/{$contact}/send")->assertOk();
        $this->postJson("/api/verify/{$contact}", ["code" => "123456"])->assertOk();
        expect($user->refresh()->{$contact . "_verified_at"})->not->toBeNull();
    }

    auth()->forgetGuards();
    $this->postJson($endpoint, $profile)->assertSuccessful()
        ->assertJsonPath("user.type", $type)->assertJsonMissingPath("user.gid")->assertJsonMissingPath("user.gid_type");

    $user->refresh();
    if ($type === "organizational") {
        expect($user->organization->cac)->toBe("RC-1234567")
            ->and($user->organization->address->street)->toBe("Test business address");
    } else {
        expect($user->gid)->toBe("00123456789")
            ->and($user->getRawOriginal("gid"))->not->toBe($user->gid)
            ->and($user->address->street)->toBe("Test home address");
    }

    $this->postJson($endpoint, $profile)->assertForbidden();
})->with(["individual", "organizational"]);

it("rejects invalid web signup fields and duplicate normalized contacts", function (): void {
    $account = array_diff_key($this->details, array_flip(["gid", "gid_type", "farmer_type", "address"]));
    User::factory()->create(["email" => "example@example.test", "phone" => "+2348031234567"]);
    $this->postJson("/api/register", ["role" => "admin", "phone_verified_at" => now(), "password_confirmation" => "wrong"] + $account)
        ->assertUnprocessable()->assertJsonValidationErrors(["email", "phone", "role", "phone_verified_at", "password"]);
    $this->postJson("/api/register")->assertJsonValidationErrors(["firstname", "lastname", "email", "phone", "password"])
        ->assertJsonMissingValidationErrors(["gid", "gid_type", "address", "farmer_type", "verification_token"]);
});

it("checks identity, location and organization ownership before saving a profile", function (): void {
    $user  = User::factory()->create(["phone" => "+2348031234567", "phone_verified_at" => now()]);
    $other = State::create(["code" => "OTHER", "label" => "Another state"]);
    $this->withToken($user->createToken("web", ["farmer"])->plainTextToken)->postJson("/api/profile/setup", [
        "farmer_type"     => "organizational",
        "gid"             => "123",
        "gid_type"        => "nin",
        "address"         => ["state_id" => $other->id] + $this->details["address"],
        "organization_id" => 1,
        "organization"    => ["id" => 1] + $this->organization,
    ])->assertUnprocessable()->assertJsonValidationErrors(["gid", "address.area_id", "organization_id", "organization"]);
    expect($user->refresh()->gid)->toBeNull()->and($user->address)->toBeNull()->and($user->farmer_type)->toBeNull();
});

it("requires both verified contacts and a farmer token for setup", function (): void {
    $user = User::factory()->create();
    $this->withToken($user->createToken("web", ["farmer"])->plainTextToken)->postJson("/api/profile/setup")->assertForbidden();
    $user->forceFill(["phone" => "+2348031234567", "phone_verified_at" => now()])->save();
    auth()->forgetGuards();
    $this->withToken($user->createToken("web", ["verify-contact"])->plainTextToken)->postJson("/api/profile/setup")->assertForbidden();
});

it("rejects guests at organization creation", function (): void {
    $this->postJson("/api/organization/create")->assertUnauthorized();
});

it("rejects duplicate organization contacts and CAC", function (): void {
    $user = User::factory()->create(["phone" => "+2348031234567", "phone_verified_at" => now()]);
    Organization::create(["cac" => "RC-1234567"] + $this->organizationRecord);

    $this->actingAs($user->refresh(), "web")->postJson("/api/organization/create", [
        "cac"   => "rc-1234567",
        "phone" => "08031234568",
        "email" => "Growers@example.test",
    ] + $this->organization)->assertUnprocessable()->assertJsonValidationErrors(["cac", "phone", "email"]);
});

it("rolls back organization creation if membership fails", function (): void {
    $user = User::factory()->create(["phone" => "+2348031234567", "phone_verified_at" => now()]);
    $user->organizations()->attach(Organization::create($this->organizationRecord));
    $service      = new OrganizationService($user);
    $organization = new Organization;
    $data         = fluent(["cac" => "RC-1234567", "email" => "second@example.test", "phone" => "+2348031234569"] + $this->organization);

    expect(fn () => $service->create($organization, $data))->toThrow(UniqueConstraintViolationException::class);
    expect(Organization::where("cac", "RC-1234567")->exists())->toBeFalse()
        ->and($organization->address()->exists())->toBeFalse()
        ->and($user->refresh()->gid)->toBeNull()
        ->and($user->address)->toBeNull();
});
