<?php

use App\Enums\User\Role;
use App\Enums\User\Type;
use App\Models\Organization;
use App\Models\State;
use App\Models\User;
use App\Services\AuthService;
use App\Services\OrganizationService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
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
    ];
    $this->organization = $this->organizationRecord + [
        "address" => ["street" => "Test business address"] + $location,
    ];
});

it("renders the farmer onboarding form", function () {
    $this->get(route("register"))->assertInertia(fn (AssertableInertia $page) => $page
        ->component("auth/Register")
        ->has("gidTypes", 4)
        ->has("states")
        ->where("gidTypes.0.value", "nin")
        ->where("gidTypes.1.value", "dln")
        ->where("gidTypes.2.value", "vin")
        ->where("gidTypes.3.value", "ipn"));
});

it("requires verification even if a registration supplies its own timestamp", function (): void {
    $this->postJson("/register", ["phone_verified_at" => now()] + $this->details)->assertJsonValidationErrors("phone");
    $this->assertGuest();
});

it("creates an individual farmer and protects their government ID", function () {
    config(["termii.api_key" => "test", "termii.from" => "Test"]);
    Http::fake(["*" => Http::response(["code" => "ok"])]);
    $phone = ["phone" => "+2348031234567"];
    $this->postJson("/register/code", $phone)->assertExactJson(["sent" => true]);
    $sms = Http::recorded()->first()[0];
    expect($sms["to"])->toBe("2348031234567");
    preg_match("/[0-9]{6}/", $sms["sms"], $matches);
    $this->postJson("/register/verify", $phone + ["code" => $matches[0]])->assertOk();
    $this->postJson("/register/verify", $phone + ["code" => $matches[0]])->assertJsonValidationErrors("code");
    $this->postJson("/register", ["phone" => "08031234568"] + $this->details)->assertJsonValidationErrors("phone");
    $this->post(route("auth.ajax.register"), $this->details)->assertSessionMissing("registration")->assertRedirectToRoute("profile.page.single");
    $user = User::whereEmail("example@example.test")->sole();
    $this->assertAuthenticatedAs($user);

    expect($user->individual->user->is($user))->toBeTrue()
        ->and($user->farmer_type)->toBe(Type::INDIVIDUAL)
        ->and($user->hasRole(Role::FARMER))->toBeTrue()
        ->and($user->hasAnyRole([Role::ADMIN, Role::MANAGER]))->toBeFalse()
        ->and($user->hasRole([Role::FARMER, Role::ADMIN]))->toBeTrue()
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

    $this->get("/profile")->assertInertia(fn (AssertableInertia $page) => $page
        ->where("address.street", "Test home address")->where("address.area", "Test district")
        ->where("auth.user.firstname", "Ada")->where("auth.user.role", "farmer")
        ->where("auth.user.farmer_type", "individual")->where("canConvert", true)
        ->missing("auth.user.gid")->missing("auth.user.address")->has("organizations", 0));
});

it("links the registered organisation to its contact person", function () {
    $this->withSession(["registration" => ["phone" => "+2348031234567", "verified_at" => now()]]);
    $this->postJson("/register", ["farmer_type" => "organizational", "organization" => $this->organization] + $this->details)
        ->assertCreated()->assertJsonPath("user.farmer_type", "organizational")->assertJsonPath("user.role", "farmer")->assertJsonMissingPath("user.gid");

    $user = auth()->user();
    $user->load("organizations");
    expect($user->farmer_type)->toBe(Type::ORGANIZATIONAL)
        ->and($user->individual)->toBeNull()
        ->and($user->organization->cac)->toBe("RC10009")
        ->and($user->organizations()->sole()->users()->sole()->is($user))->toBeTrue()
        ->and($user->organizations()->sole()->address->street)->toBe("Test business address")
        ->and($user->address->street)->toBe("Test home address");

    $this->get("/profile")->assertInertia(fn (AssertableInertia $page) => $page
        ->where("auth.user.farmer_type", "organizational")->where("canConvert", false)
        ->where("organizations.0.address.street", "Test business address")->has("organizations", 1)->where("organizations.0.cac", "RC10009")->where("organizations.0.title", "Test Growers"));
});

it("rejects inconsistent or incomplete registration without creating an account", function ($change, $error) {
    $this->postJson("/register", $change + $this->details)->assertJsonValidationErrors($error);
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

    $this->postJson("/register", ["farmer_type" => "organizational", "organization" => $this->organization] + $this->details)
        ->assertJsonValidationErrors(["organization.cac", "phone"]);
    expect(Organization::where("cac", "RC10009")->count())->toBe(1);
});

it("keeps identity fields out of flashed input after a validation error", function () {
    $this->from("/register")->post("/register", [
        "farmer_type"           => "organizational",
        "organization"          => $this->organization,
        "password_confirmation" => "mismatch",
    ] + $this->details)->assertSessionHasErrors("password");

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
    $this->withSession(["registration" => ["phone" => "+2348031234567", "verified_at" => now()]]);
    $this->postJson("/register", ["gid_type" => $code, "gid" => $number] + $this->details)->assertCreated()->assertJsonPath("user.farmer_type", "individual");
    $user = auth()->user()->refresh();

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

it("rejects registration of a second organisation before saving it", function () {
    $user = User::factory()->create();
    $user->organizations()->attach(Organization::create($this->organizationRecord));
    $data = fluent(["cac" => "RC10010"] + $this->organization);

    expect(fn () => app(OrganizationService::class)->register(new Organization, $user, $data))
        ->toThrow(ValidationException::class);
    expect(Organization::where("cac", "RC10010")->exists())->toBeFalse();
});

it("rejects duplicate organisation links", function () {
    $user         = User::factory()->create();
    $organization = Organization::create($this->organizationRecord);
    $user->organizations()->attach($organization);
    $organization->users()->attach($user);
})->throws(UniqueConstraintViolationException::class);

it("requires a password, informed consent and an unused CAC before conversion", function () {
    $user = app(AuthService::class)->register(fluent($this->details));
    Organization::create(["cac" => "RC10009"] + $this->organizationRecord);
    $this->actingAs($user)->postJson(route("profile.ajax.convert"), ["current_password" => "wrong", ...$this->organization])
        ->assertUnprocessable()->assertJsonValidationErrors(["current_password", "confirmation", "cac"]);
    expect($user->refresh()->individual)->not->toBeNull()
        ->and($user->organizations)->toBeEmpty();
});

it("prevents conversion by an existing organisation member", function () {
    $user = app(AuthService::class)->register(fluent($this->details));
    $user->organizations()->attach(Organization::create($this->organizationRecord));
    expect($user->farmer_type)->toBe(Type::INDIVIDUAL);
    $this->actingAs($user)->get("/profile")->assertInertia(fn (AssertableInertia $page) => $page
        ->where("auth.user.farmer_type", "individual")
        ->where("canConvert", false)
        ->has("organizations", 1));
    $this->postJson(route("profile.ajax.convert"))->assertForbidden();
});

it("prevents restoring an individual profile after organisational registration", function () {
    $user = app(AuthService::class)->register(fluent(["farmer_type" => "organizational", "organization" => $this->organization] + $this->details));
    $user->organizations()->detach();
    $user->individual()->create();
})->throws(QueryException::class, "23514");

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
