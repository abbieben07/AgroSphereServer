<?php

use App\Models\Address;
use App\Models\Organization;
use App\Models\State;
use App\Models\User;
use App\Services\AddressService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->withoutVite();
    $this->user    = User::factory()->create();
    $this->state   = State::create(["code" => "TEST", "label" => "Test state"]);
    $this->area    = $this->state->areas()->create(["code" => "LOCAL", "label" => "Test area"]);
    $this->address = ["street" => "1 Main Street", "city" => "Test city", "area_id" => $this->area->id, "state_id" => $this->state->id];
    $this->profile = ["firstname" => "Ada", "lastname" => "Test", "phone" => null];
    $this->actingAs($this->user);
});

it("edits the home address in place and loads state and area names", function (): void {
    $home = Address::factory()->for($this->user, "addressable")->create(["area_id" => $this->area->id]);
    $this->patch("/profile/update", $this->profile + ["address" => $this->address])->assertRedirectToRoute("profile.page.single");
    expect($home->refresh()->street)->toBe("1 Main Street")
        ->and($home->addressable->is($this->user))->toBeTrue()
        ->and($this->area->addresses()->sole()->is($home))->toBeTrue()
        ->and($this->state->addresses()->sole()->is($home))->toBeTrue();
    $this->get("/profile/update")->assertInertia(fn (AssertableInertia $page) => $page
        ->where("address.city", "Test city")->where("address.area", "Test area")->where("address.state", "Test state")
        ->where("address.area_id", $this->area->id)->missing("auth.user.address"));
});

it("allows another current member to edit a shared address and rejects a former member", function (): void {
    $organization = Organization::create(["title" => "Test Farmers", "cac" => "RC10001"]);
    $organization->users()->attach([User::factory()->create()->id, $this->user->id]);
    $payload = $this->profile + ["organization" => ["id" => $organization->id, "address" => $this->address]];
    $this->patchJson("/profile/update", $payload)->assertOk();
    expect($organization->address->street)->toBe("1 Main Street")->and($this->user->address)->toBeNull();
    $this->get("/profile/update")->assertInertia(fn (AssertableInertia $page) => $page
        ->where("organization.id", $organization->id)->where("organization.address.street", "1 Main Street"));
    $organization->users()->detach($this->user);
    $payload["organization"]["address"]["street"] = "Other street";
    $this->patchJson("/profile/update", $payload)->assertJsonValidationErrors("organization.id");
    expect($organization->address->refresh()->street)->toBe("1 Main Street");
});

it("rejects incomplete, mismatched and disabled locations", function (): void {
    $other = State::create(["code" => "OTHER", "label" => "Other state"]);
    $this->patchJson("/profile/update", $this->profile + ["address" => ["street" => "Street"]])
        ->assertJsonValidationErrors(["address.city", "address.area_id", "address.state_id"]);
    $this->patchJson("/profile/update", $this->profile + ["address" => ["state_id" => $other->id] + $this->address])
        ->assertJsonValidationErrors("address.area_id");
    $this->area->update(["enabled" => false]);
    $this->patchJson("/profile/update", $this->profile + ["address" => $this->address])->assertJsonValidationErrors("address.area_id");
    $this->area->update(["enabled" => true]);
    $this->state->update(["enabled" => false]);
    $this->patchJson("/profile/update", $this->profile + ["address" => $this->address])->assertJsonValidationErrors("address.state_id");
    expect($this->user->address)->toBeNull();
});

it("keeps the home address when converting to an organization", function (): void {
    $this->user->individual()->create();
    $home = $this->user->address()->create($this->address);
    $this->post("/profile/convert", [
        "title"            => "Test Farmers", "cac" => "RC10001", "address" => ["street" => "2 Main Street"] + $this->address,
        "current_password" => "password", "confirmation" => true,
    ])->assertRedirectToRoute("profile.page.single");
    expect($this->user->refresh()->address->is($home))->toBeTrue()
        ->and($this->user->organization->address->street)->toBe("2 Main Street");
});

it("keeps user and organisation addresses separate through updates and deletion", function (): void {
    $organization = Organization::create(["title" => "Test Farmers", "cac" => "RC10002"]);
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
