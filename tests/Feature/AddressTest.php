<?php

use App\Models\Address;
use App\Models\Organization;
use App\Models\State;
use App\Models\User;
use App\Services\AddressService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->withoutVite();
    $this->user    = User::factory()->create();
    $this->state   = State::create(["code" => "TEST", "label" => "Test state"]);
    $this->area    = $this->state->areas()->create(["code" => "LOCAL", "label" => "Test area"]);
    $this->address = ["street" => "1 Main Street", "city" => "Test city", "area_id" => $this->area->id, "state_id" => $this->state->id];
    $this->profile = ["firstname" => "Ada", "lastname" => "Test", "phone" => null];
    $this->withToken($this->user->createToken("mobile")->plainTextToken);
});

it("edits the home address in place and loads state and area names", function (): void {
    $home = Address::factory()->for($this->user, "addressable")->create(["area_id" => $this->area->id]);
    $this->patchJson("/api/profile/update", $this->profile + ["address" => $this->address])->assertOk();
    expect($home->refresh()->street)->toBe("1 Main Street")
        ->and($home->addressable->is($this->user))->toBeTrue()
        ->and($this->area->addresses()->sole()->is($home))->toBeTrue()
        ->and($this->state->addresses()->sole()->is($home))->toBeTrue();
    $this->getJson("/api/profile")
        ->assertJsonPath("address.city", "Test city")->assertJsonPath("address.area", "Test area")->assertJsonPath("address.state", "Test state")
        ->assertJsonPath("address.area_id", $this->area->id)->assertJsonMissingPath("user.address");
});

it("allows another current member to edit a shared address and rejects a former member", function (): void {
    $organization = Organization::create(["title" => "Test Farmers", "cac" => "RC10001", "email" => "farmers@example.test", "phone" => "+2348031234568"]);
    $organization->users()->attach([User::factory()->create()->id, $this->user->id]);
    $payload = $this->profile + ["organization" => ["id" => $organization->id, "address" => $this->address]];
    $this->patchJson("/api/profile/update", $payload)->assertOk();
    expect($organization->address->street)->toBe("1 Main Street")->and($this->user->address)->toBeNull();
    $this->getJson("/api/profile")
        ->assertJsonPath("organizations.0.id", $organization->id)->assertJsonPath("organizations.0.address.street", "1 Main Street");
    $organization->users()->detach($this->user);
    $payload["organization"]["address"]["street"] = "Other street";
    $this->patchJson("/api/profile/update", $payload)->assertJsonValidationErrors("organization.id");
    expect($organization->address->refresh()->street)->toBe("1 Main Street");
});

it("rejects incomplete, mismatched and disabled locations", function (): void {
    $other = State::create(["code" => "OTHER", "label" => "Other state"]);
    $this->patchJson("/api/profile/update", $this->profile + ["address" => ["street" => "Street"]])
        ->assertJsonValidationErrors(["address.city", "address.area_id", "address.state_id"]);
    $this->patchJson("/api/profile/update", $this->profile + ["address" => ["state_id" => $other->id] + $this->address])
        ->assertJsonValidationErrors("address.area_id");
    $this->area->update(["enabled" => false]);
    $this->patchJson("/api/profile/update", $this->profile + ["address" => $this->address])->assertJsonValidationErrors("address.area_id");
    $this->area->update(["enabled" => true]);
    $this->state->update(["enabled" => false]);
    $this->patchJson("/api/profile/update", $this->profile + ["address" => $this->address])->assertJsonValidationErrors("address.state_id");
    expect($this->user->address)->toBeNull();
});

it("creates an organization with its own address and the signed-in user", function (): void {
    $this->user->update(["phone" => "+2348031234567", "phone_verified_at" => now()]);
    $home = $this->user->address()->create($this->address);

    $this->postJson("/api/organization/create", [
        "title"   => "Test Farmers",
        "cac"     => "rc-1234567",
        "email"   => "Farmers@example.test",
        "phone"   => "+2348031234568",
        "website" => "https://farmers.example.test",
        "address" => ["street" => "2 Main Street"] + $this->address,
    ])->assertCreated()
        ->assertJsonPath("user.type", "organizational")
        ->assertJsonPath("organization.cac", "RC-1234567")
        ->assertJsonPath("organization.email", "farmers@example.test")
        ->assertJsonPath("organization.phone", "+2348031234568")
        ->assertJsonPath("organization.website", "https://farmers.example.test")
        ->assertJsonPath("organization.address.area", "Test area");

    $organization = $this->user->organizations()->sole();

    expect($organization->title)->toBe("Test Farmers")
        ->and($organization->address->street)->toBe("2 Main Street")
        ->and($this->user->fresh()->address->is($home))->toBeTrue();

    $this->postJson("/api/organization/create")->assertForbidden();
});

it("requires verified contacts to create an organization", function (): void {
    $this->postJson("/api/organization/create")->assertForbidden();
});

it("validates organization fields and the selected area", function (): void {
    $this->user->update(["phone" => "+2348031234567", "phone_verified_at" => now()]);
    $other = State::create(["code" => "OTHER", "label" => "Other"]);

    $this->postJson("/api/organization/create", [
        "cac"     => "RC-",
        "website" => "invalid",
        "address" => ["state_id" => $other->id] + $this->address,
    ])->assertUnprocessable()->assertJsonValidationErrors(["title", "email", "phone", "cac", "website", "address.area_id"]);

    expect($this->user->organizations()->exists())->toBeFalse();
});

it("keeps the home address when converting to an organization", function (): void {
    $this->user->update(["gid_type" => "nin", "gid" => "00123456789"]);
    $home = $this->user->address()->create($this->address);
    $this->postJson("/api/profile/convert", [
        "title"            => "Test Farmers", "cac" => "RC-1234567", "email" => "farmers@example.test", "phone" => "+2348031234568", "address" => ["street" => "2 Main Street"] + $this->address,
        "current_password" => "password", "confirmation" => true,
    ])->assertOk();
    expect($this->user->refresh()->address->is($home))->toBeTrue()
        ->and($this->user->organization->address->street)->toBe("2 Main Street");
});

it("keeps user and organisation addresses separate through updates and deletion", function (): void {
    $organization = Organization::create(["title" => "Test Farmers", "cac" => "RC10002", "email" => "farmers@example.test", "phone" => "+2348031234568"]);
    $addresses    = app(AddressService::class);
    $addresses->save($organization, $this->address);
    $addresses->save($this->user, ["street" => "Home Lane"] + $this->address);
    $addresses->save($this->user, ["street" => "Home Road"] + $this->address);

    $home = $this->user->address()->sole();
    expect($home->addressable->is($this->user))->toBeTrue()
        ->and($home->street)->toBe("Home Road")
        ->and($organization->address->addressable->is($organization))->toBeTrue()
        ->and($organization->address->street)->toBe("1 Main Street");

    $this->user->forceDelete();
    expect($home->fresh())->toBeNull()
        ->and($organization->address()->exists())->toBeTrue();
});

it("retains a soft deleted user's address until permanent deletion", function (): void {
    $home = $this->user->address()->create($this->address);
    expect(User::query()->has("address")->with("address")->findOrFail($this->user->id)->address->is($home))->toBeTrue();
    $this->user->delete();
    expect($home->fresh())->not->toBeNull();
    $this->user->restore();
    expect($this->user->address()->sole()->is($home))->toBeTrue();
    $this->user->forceDelete();
    expect($home->fresh())->toBeNull();
});

it("rejects a second address for the same owner", function (): void {
    $this->user->address()->create($this->address);
    $this->user->address()->create($this->address);
})->throws(UniqueConstraintViolationException::class);
