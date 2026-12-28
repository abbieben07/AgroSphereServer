<?php

use App\Enums\FarmStatus;
use App\Enums\User\Role;
use App\Enums\User\Type;
use App\Models\Farm;
use App\Models\Individual;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

it("allows an individual without membership to convert", function (): void {
    $user = new User;
    $user->setRelation("individual", new Individual);
    $user->setRelation("organizations", new Collection);

    expect($user->organization)->toBeNull()
        ->and($user->farmer_type)->toBe(Type::INDIVIDUAL)
        ->and($user->canConvertToOrganization())->toBeTrue();
});

it("reflects the current organisation when membership changes", function (): void {
    $user         = new User;
    $organization = new Organization;
    $user->setRelation("individual", null);
    $user->setRelation("organizations", new Collection([$organization]));

    expect($user->organization)->toBe($organization)
        ->and($user->farmer_type)->toBe(Type::ORGANIZATIONAL)
        ->and($user->canConvertToOrganization())->toBeFalse();

    $user->setRelation("organizations", new Collection);
    expect($user->organization)->toBeNull()
        ->and($user->farmer_type)->toBeNull();
});

it("keeps an individual profile when the farmer also has a membership", function (): void {
    $user = new User;
    $user->setRelation("individual", new Individual);
    $user->setRelation("organizations", new Collection([new Organization]));

    expect($user->farmer_type)->toBe(Type::INDIVIDUAL)
        ->and($user->canConvertToOrganization())->toBeFalse();
});

it("does not classify staff as farmers", function (Role $role): void {
    $user       = new User;
    $user->role = $role;
    $user->setRelation("individual", new Individual);
    $user->setRelation("organizations", new Collection([new Organization]));

    expect($user->farmer_type)->toBeNull()
        ->and($user->canConvertToOrganization())->toBeFalse();
})->with([Role::ADMIN, Role::MANAGER]);

it("resolves the current farm owner after a transfer", function (): void {
    $farm          = new Farm;
    $user          = new User;
    $user->id      = 1;
    $farm->user_id = $user->id;
    $farm->setRelation("user", $user);

    expect($farm->status)->toBe(FarmStatus::Active)
        ->and($farm->version)->toBe(1)
        ->and($farm->owner)->toBe($user);

    $organization  = new Organization;
    $farm->user_id = null;
    $farm->setRelation("organization", $organization);
    expect($farm->owner)->toBe($organization);
});
