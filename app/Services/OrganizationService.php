<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;

class OrganizationService extends Service
{
    public function create(Organization &$organization, Fluent $data): void
    {
        DB::transaction(function () use ($organization, $data): void {
            $organization->title   = $data->title;
            $organization->cac     = $data->cac;
            $organization->email   = $data->email;
            $organization->phone   = $data->phone;
            $organization->website = $data->website;

            $organization->save();

            app(AddressService::class)->save($organization, $data->address);

            $organization->users()->attach($this->user);
            $this->user->unsetRelation("organizations");
        });
    }

    public function convert(Fluent $data): Organization
    {
        return DB::transaction(function () use ($data): Organization {
            $user = User::query()->lockForUpdate()->findOrFail($this->user->id);

            abort_unless($user->canConvertToOrganization(), 403);

            $organization = new Organization;

            $this->create($organization, $data);

            Farm::whereBelongsTo($user)->update([
                "user_id"         => null,
                "organization_id" => $organization->id,
            ]);

            return $organization;
        });
    }
}
