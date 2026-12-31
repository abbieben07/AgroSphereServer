<?php

use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

it("requires authentication to load states and areas", function (): void {
    $this->getJson("/api/states")->assertUnauthorized();
    $this->getJson("/api/states/unknown/areas")->assertUnauthorized();
});

it("returns enabled states with their available areas in alphabetical order", function (): void {
    $state = State::create(["code" => "TEST", "label" => "Test state"]);
    $west  = $state->areas()->create(["code" => "TEST-W", "label" => "West"]);
    $east  = $state->areas()->create(["code" => "TEST-E", "label" => "East"]);
    $state->areas()->create(["code" => "TEST-N", "label" => "North", "enabled" => false]);
    $disabled = State::create(["code" => "OFF", "label" => "Disabled", "enabled" => false]);
    $disabled->areas()->create(["code" => "OFF-S", "label" => "South"]);
    $other = State::create(["code" => "OTHER", "label" => "Other state"]);
    $other->areas()->create(["code" => "OTHER-W", "label" => "West"]);
    State::create(["code" => "EMPTY", "label" => "Empty"]);

    $this->actingAs(User::factory()->make(), "web")->getJson("/api/states?search=test%20state")
        ->assertOk()
        ->assertJsonPath("results", [["id" => $state->id, "text" => "Test state"]])
        ->assertJsonPath("pagination.more", false);

    $this->getJson("/api/states?search=Disabled")->assertJsonCount(0, "results");
    $this->getJson("/api/states?search=Empty")->assertJsonCount(0, "results");

    $this->getJson("/api/states/{$disabled->id}/areas")->assertNotFound();
    $this->getJson("/api/states/unknown/areas")->assertNotFound();

    $this->getJson("/api/states/{$state->id}/areas?number=1")
        ->assertOk()
        ->assertJsonPath("results", [["id" => $east->id, "text" => "East"]])
        ->assertJsonPath("pagination.more", true);

    $this->getJson("/api/states/{$state->id}/areas?number=1&offset=1")
        ->assertOk()
        ->assertJsonPath("results", [["id" => $west->id, "text" => "West"]])
        ->assertJsonPath("pagination.more", false);
});
