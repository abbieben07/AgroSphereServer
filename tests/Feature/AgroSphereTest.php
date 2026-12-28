<?php

use App\Enums\User\Role;
use App\Enums\User\Type;
use App\Models\Area;
use App\Models\Category;
use App\Models\Document;
use App\Models\Organization;
use App\Models\State;
use App\Models\User;
use App\Services\AddressService;
use App\Services\OrganizationService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    $state         = State::create(["code" => "TEST", "label" => "Test state"]);
    $area          = Area::create(["state_code" => "TEST", "code" => "LOCAL", "label" => "Test district"]);
    $this->address = ["street" => "North Road", "city" => "Test city", "state_id" => $state->id, "area_id" => $area->id];
    $this->owner   = User::factory()->create();
});

it("links onboarding areas to their states", function () {
    $area = Area::findOrFail($this->address["area_id"]);

    expect($area->code)->toBe("LOCAL")
        ->and($area->state->areas()->sole()->is($area))->toBeTrue();
});

it("defaults to farmer and persists the account role", function () {
    $user = User::factory()->create();
    expect($user->refresh()->role)->toBe(Role::FARMER);

    foreach ([Role::MANAGER, Role::ADMIN] as $role) {
        $user->role = $role;
        $user->save();
        expect($user->refresh()->hasRole($role))->toBeTrue();
    }
});

it("rejects unknown roles in PostgreSQL", function () {
    $user = User::factory()->create();
    User::whereKey($user)->update(["role" => "owner"]);
})->throws(QueryException::class, "23514");

it("keeps verified phone accounts distinct even without an email", function () {
    $profile = ["email" => null, "email_verified_at" => null, "phone" => "+2348000000001", "phone_verified_at" => now()];
    $user    = User::factory()->create($profile);
    expect($user->refresh()->phone_verified_at)->not->toBeNull();
    User::factory()->create($profile);
})->throws(QueryException::class, "23505");

it("permanently converts the individual to an organisation account", function (): void {
    $user           = $this->owner;
    $user->password = "Farm-password-123";
    $user->save();
    $user->individual()->create();

    $this->actingAs($user)->post(route("profile.ajax.convert"), [
        "title"        => "North Farms", "cac" => "rc123", "address" => $this->address,
        "confirmation" => "on", "current_password" => "Farm-password-123",
    ])->assertRedirectToRoute("profile.page.single");

    $organization = $user->refresh()->organizations()->sole();
    expect($user->individual)->toBeNull()
        ->and($user->farmer_type)->toBe(Type::ORGANIZATIONAL)
        ->and($organization->cac)->toBe("RC123")
        ->and($organization->users()->sole()->is($user))->toBeTrue();
    $this->actingAs($user)->postJson(route("profile.ajax.convert"))->assertForbidden();
});

it("prevents an individual profile after conversion even if membership ends", function () {
    $user = $this->owner;
    $user->individual()->create();
    $user->load(["individual", "organizations"]);
    expect($user->farmer_type)->toBe(Type::INDIVIDUAL);

    $service      = new OrganizationService($user);
    $organization = $service->convert(fluent(["title" => "North Farms", "cac" => "RC123", "address" => $this->address]));
    expect($user->farmer_type)->toBe(Type::ORGANIZATIONAL);

    $user->organizations()->detach($organization);
    expect($user->farmer_type)->toBeNull()
        ->and($user->canConvertToOrganization())->toBeFalse();
    $user->individual()->create();
})->throws(QueryException::class, "23514");

describe("farm ownership and access", function (): void {
    beforeEach(function (): void {
        $this->farm = $this->owner->ownedFarms()->create(["name" => "North", "type_code" => "crop", "state_code" => "TEST", "area_code" => "LOCAL"]);
    });

    it("links a farm to its location and address", function (): void {
        app(AddressService::class)->save($this->farm, $this->address);

        expect($this->farm->area->id)->toBe($this->address["area_id"])
            ->and($this->farm->state->id)->toBe($this->address["state_id"])
            ->and($this->farm->address->addressable->is($this->farm))->toBeTrue();
    });

    it("transfers only personally owned farms during conversion", function (): void {
        $individual = $this->owner->individual()->create();
        $other      = User::factory()->create();
        $shared     = $this->farm->replicate();
        $other->ownedFarms()->save($shared);
        $this->owner->farms()->attach($shared);

        expect($this->farm->individual->is($individual))->toBeTrue();
        $service      = new OrganizationService($this->owner);
        $organization = $service->convert(fluent(["title" => "North Farms", "cac" => "RC123", "address" => $this->address]));

        expect($this->farm->fresh()->owner->is($organization))->toBeTrue()
            ->and($shared->fresh()->owner->is($other))->toBeTrue()
            ->and($this->owner->accessibleFarms()->count())->toBe(2);
    });

    it("links multiple farms and users without changing roles", function () {
        $farmer  = User::factory()->create();
        $manager = User::factory()->create(["role" => Role::MANAGER]);
        $other   = $this->farm->replicate();
        $other->save();
        $farmer->farms()->attach([$this->farm->id, $other->id]);
        $this->farm->users()->attach($manager);

        expect($this->farm->users()->count())->toBe(2)
            ->and($farmer->farms()->count())->toBe(2)
            ->and($manager->farms()->sole()->is($this->farm))->toBeTrue();

        $farmer->farms()->detach($this->farm);
        expect($farmer->farms()->sole()->is($other))->toBeTrue()
            ->and($this->farm->users()->sole()->role)->toBe(Role::MANAGER);
    });

    it("prevents duplicate farm links", function () {
        $user = User::factory()->create();
        $this->farm->users()->attach($user);
        $user->farms()->attach($this->farm);
    })->throws(QueryException::class, "23505");

    it("keeps personal and organisational farm ownership separate from shared access", function () {
        $organization = Organization::create(["title" => "Test cooperative", "cac" => "RC102"]);
        $farm         = $organization->farms()->create(["name" => "South", "type_code" => "crop", "state_code" => "TEST", "area_code" => "LOCAL"]);
        $this->owner->organizations()->attach($organization);
        $this->owner->farms()->attach($farm);

        expect($this->farm->fresh()->owner->is($this->owner))->toBeTrue()
            ->and($this->owner->ownedFarms()->sole()->is($this->farm))->toBeTrue()
            ->and($farm->fresh()->owner->is($organization))->toBeTrue()
            ->and($organization->farms()->sole()->is($farm))->toBeTrue()
            ->and($farm->user)->toBeNull();

        $this->owner->farms()->detach($farm);
        $this->owner->organizations()->detach($organization);
        expect($farm->fresh()->owner->is($organization))->toBeTrue();
    });

    it("rejects a farm without an owner", function () {
        $this->farm->user()->dissociate();
        $this->farm->save();
    })->throws(QueryException::class, "23514");

    it("rejects a farm with two owners", function () {
        $organization = Organization::create(["title" => "Test cooperative", "cac" => "RC102"]);
        $this->farm->organization()->associate($organization);
        $this->farm->save();
    })->throws(QueryException::class, "23514");

    it("protects the owner of an existing farm from deletion", function () {
        $this->owner->forceDelete();
    })->throws(QueryException::class, "23503");
});

describe("farm management and advisory features", function (): void {
    beforeEach(function (): void {
        $this->markTestSkipped("Field, activity, sync and advisory models have been removed.");
    });

    it("requires a farm link before assigning a field", function () {
        $this->field->scopes()->create(["farm_id" => $this->farm->id, "user_id" => User::factory()->create()->id]);
    })->throws(QueryException::class, "23503");

    it("clears field access and unassigns tasks when a farm link is removed", function () {
        $user = User::factory()->create();
        $user->farms()->attach($this->farm);
        $user->scopes()->create(["farm_id" => $this->farm->id, "field_id" => $this->field->id]);
        Category::create(["code" => "work", "kind" => "task", "label" => "Work"]);
        $task = $this->farm->tasks()->create([
            "assignee_id" => $user->id, "title" => "Inspect field", "category" => "work",
            "due_start"   => today(), "due_end" => today(),
        ]);
        $this->farm->users()->detach($user);
        expect($user->scopes()->exists())->toBeFalse()
            ->and($task->refresh()->assignee_id)->toBeNull()
            ->and($task->farm_id)->toBe($this->farm->id);
    });

    it("rejects a cycle pointing to a different farm", function () {
        $other = $this->farm->replicate();
        $other->save();
        $this->field->cycles()->create(["farm_id" => $other->id] + $this->allocation);
    })->throws(QueryException::class, "23503");

    it("allows consecutive seasons and rejects excess concurrent area", function () {
        $this->field->cycles()->create($this->allocation);
        $this->field->cycles()->create(["planned_plant_date" => "2027-06-02", "target_harvest_date" => null] + $this->allocation);
        expect($this->field->cycles()->count())->toBe(2);
        $this->field->cycles()->create($this->allocation);
    })->throws(QueryException::class, "23514");

    it("protects existing allocations when resizing a field", function () {
        $this->field->cycles()->create($this->allocation);
        $this->field->update(["area_ha" => 1]);
    })->throws(QueryException::class, "23514");

    it("records kobo once for an activity expense", function () {
        $user = User::factory()->create();
        Category::create(["code" => "seed", "kind" => "input", "label" => "Seed"]);
        $activity = $this->farm->activities()->create(["occurred_on" => today(), "category" => "seed", "recorded_by" => $user->id]);
        $entry    = ["activity_id" => $activity->id, "direction" => "expense", "category" => "seed", "amount_minor" => 10025, "transaction_on" => today(), "recorded_by" => $user->id];
        $this->farm->transactions()->create($entry);
        expect($activity->transactions()->sole()->amount_minor)->toBe(10025);
        $this->farm->transactions()->create($entry);
    })->throws(QueryException::class, "23505");

    it("rejects a repeated offline operation key", function () {
        $user    = User::factory()->create();
        $device  = $user->devices()->create(["installation_id" => "test", "platform" => "android"]);
        $payload = ["device_id" => $device->id, "farm_id" => $this->farm->id, "operation_key" => "retry", "entity_type" => "field", "entity_id" => $this->field->id, "mutation" => "update", "payload" => ["name" => "B"]];
        $user->operations()->create($payload);
        $user->operations()->create($payload);
    })->throws(QueryException::class, "23505");

    it("links an attachment to its farm activity and uploader", function () {
        $activity   = $this->farm->activities()->create(["occurred_on" => today(), "category" => "seed", "recorded_by" => $this->owner->id]);
        $attachment = $activity->attachments()->create([
            "user_id"    => $this->owner->id,
            "disk"       => "local",
            "path"       => "receipts/seed.pdf",
            "mime_type"  => "application/pdf",
            "size_bytes" => 1024,
        ]);

        expect($attachment->refresh()->activity->is($activity))->toBeTrue()
            ->and($this->owner->attachments()->sole()->is($attachment))->toBeTrue();
    });

    it("keeps a document chunk linked to its original revision", function () {
        $author   = User::factory()->create();
        $document = Document::create(["title" => "Planting", "slug" => "planting", "topic" => "maize"]);
        $revision = $document->revisions()->create(["author_id" => $author->id, "body" => "Guide", "status" => "published", "published_at" => now()]);
        $chunk    = $revision->chunks()->create(["position" => 1, "content" => "Guide"]);
        $document->revisions()->create(["revision" => 2, "author_id" => $author->id, "body" => "Updated guide"]);
        expect($chunk->refresh()->revision->is($revision))->toBeTrue();
    });
});
