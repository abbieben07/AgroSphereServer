<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;
use Illuminate\Validation\ValidationException;

class OrganizationService extends Service
{
    public function convert(Fluent $data): Organization
    {
        return DB::transaction(function () use ($data) {
            $user = User::query()->lockForUpdate()->findOrFail($this->user->id);

            if (! $user->canConvertToOrganization()) {
                throw ValidationException::withMessages(["organization" => "Only an individual farmer without an organisation can convert."]);
            }

            $individual   = $user->individual()->sole();
            $organization = new Organization;
            $this->register($organization, $user, $data);
            $individual->farms()->update(["user_id" => null, "organization_id" => $organization->id]);
            $individual->delete();
            $this->user->unsetRelation("individual")->unsetRelation("organizations");

            return $organization;
        });
    }

    public function register(Organization $organization, User $user, Fluent $data): void
    {
        if ($user->organizations()->exists()) {
            throw ValidationException::withMessages(["organization" => "This user already belongs to an organisation."]);
        }

        $organization->title   = $data->title;
        $organization->cac     = $data->cac;
        $organization->save();
        app(AddressService::class)->save($organization, $data->address);
        $user->organizations()->attach($organization);
        $user->unsetRelation("organizations");

        // Registration is permanent even when the membership later ends.
        DB::table("organization_registrations")->insert(["user_id" => $user->id]);
    }
}
