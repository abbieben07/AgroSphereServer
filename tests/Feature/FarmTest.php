<?php

use App\Models\Farm;
use App\Models\Organization;
use App\Models\Plot;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    $state       = State::create(["code" => "FT", "label" => "Farm state"]);
    $area        = $state->areas()->create(["code" => "FT-A", "label" => "Farm area"]);
    $this->owner = User::factory()->create(["gid_type" => "nin", "phone_verified_at" => now()])->refresh();
    $this->data  = [
        "name"      => "North Farm",
        "type_code" => "crop",
        "location"  => [
            "type"     => "Feature",
            "geometry" => ["type" => "Polygon", "coordinates" => [[[3, 6], [3.001, 6], [3.001, 6.001], [3, 6]]]],
        ],
        "address"   => ["street" => "North Road", "city" => "Town", "state_id" => $state->id, "area_id" => $area->id],
    ];
});

it("requires a session to list farms", function () {
    $this->getJson("/api/farm")->assertUnauthorized();
});

it("creates, lists, opens and updates a personal farm", function () {
    $this->actingAs($this->owner, "web");
    $id = $this->postJson("/api/farm/create", $this->data)->assertCreated()->json("farm.id");

    expect(Farm::findOrFail($id)->user_id)->toBe($this->owner->id);
    $this->getJson("/api/farm")->assertOk()->assertJsonPath("farms.0.id", $id);
    $this->getJson("/api/farm/$id")->assertOk()->assertJsonPath("farm.address.area", "Farm area")->assertJsonPath("farm.location.geometry.type", "Polygon");

    $this->data["address"]["street"] = "New Road";
    $this->patchJson("/api/farm/$id/update", ["status" => "archived"] + $this->data)
        ->assertOk()->assertJsonPath("farm.status", "archived")->assertJsonPath("farm.address.street", "New Road");
});

it("returns the current plot total separately from the administrative area", function (): void {
    $this->actingAs($this->owner, "web");
    $id = $this->postJson("/api/farm/create", $this->data)->assertCreated()
        ->assertJsonPath("farm.size_ha", 0)->json("farm.id");

    $plot   = Plot::factory()->create(["farm_id" => $id, "boundary" => $this->data["location"]]);
    $list   = $this->getJson("/api/farm")->assertOk()->assertJsonPath("farms.0.area", "Farm area");
    $single = $this->getJson("/api/farm/$id")->assertOk();

    expect($list->json("farms.0.size_ha"))->toEqualWithDelta($plot->area, 0.000001)
        ->and($single->json("farm.size_ha"))->toEqualWithDelta($plot->area, 0.000001);

    $plot->delete();
    $this->getJson("/api/farm/$id")->assertOk()->assertJsonPath("farm.size_ha", 0);
});

it("keeps other farms private and assignments read only", function () {
    $id = $this->actingAs($this->owner, "web")->postJson("/api/farm/create", $this->data)->assertCreated()->json("farm.id");

    $member = User::factory()->create(["gid_type" => "nin", "phone_verified_at" => now()])->refresh();
    auth()->forgetGuards();
    $this->actingAs($member, "web")->getJson("/api/farm")->assertJsonCount(0, "farms");
    $this->getJson("/api/farm/$id")->assertForbidden();
    Farm::findOrFail($id)->users()->attach($member);
    $this->getJson("/api/farm/$id")->assertOk()->assertJsonPath("farm.can_update", false);
    $this->patchJson("/api/farm/$id/update", ["status" => "active"] + $this->data)->assertForbidden();
});

it("uses the signed in member's organization", function () {
    $organization = Organization::create(["title" => "Farm Group", "cac" => "RC-7654321", "email" => "group@example.test", "phone" => "+2348031234567"]);
    $this->actingAs($this->owner, "web")->postJson("/api/farm/create", $this->data)->assertCreated();

    $creator = User::factory()->create(["phone_verified_at" => now()])->refresh();
    $member  = User::factory()->create(["phone_verified_at" => now()])->refresh();
    $organization->users()->attach([$creator->id, $member->id]);

    auth()->forgetGuards();
    $id = $this->actingAs($creator, "web")->postJson("/api/farm/create", $this->data)->assertCreated()->json("farm.id");

    auth()->forgetGuards();
    $this->actingAs($member, "web")->patchJson("/api/farm/$id/update", ["status" => "active"] + $this->data)->assertOk();

    expect($organization->farms()->findOrFail($id)->user_id)->toBeNull();
});

it("rejects owner overrides, unsupported farm types and mismatched locations", function () {
    $this->data["address"]["state_id"] = State::create(["code" => "FT2", "label" => "Other state"])->id;
    $this->actingAs($this->owner, "web")->postJson("/api/farm/create", ["user_id" => 1, "type_code" => "mixed"] + $this->data)
        ->assertUnprocessable()->assertJsonValidationErrors(["user_id", "type_code", "address.area_id"]);
});

it("rejects crossing farm boundaries", function () {
    $this->data["location"]["geometry"]["coordinates"] = [[[3, 6], [4, 7], [4, 6], [3, 7], [3, 6]]];
    $this->actingAs($this->owner, "web")->postJson("/api/farm/create", $this->data)
        ->assertUnprocessable()->assertJsonValidationErrors(["location"]);
});
