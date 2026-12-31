<?php

namespace App\Services\Admin;

use App\Custom\Datatable;
use App\Http\Resources\Admin\OrganizationResource;
use App\Models\Organization;
use App\Services\AddressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;

class OrganizationService
{
    public function datatable(Request $request): JsonResponse
    {
        $query = Organization::query()->select(["id", "title", "email", "cac"])->withCount(["users", "farms"]);

        return Datatable::records($request, $query, ["title", "email", "phone", "cac"], OrganizationResource::class);
    }

    public function create(Organization &$organization, Fluent $data): void
    {
        $this->update($organization, $data);
    }

    public function update(Organization &$organization, Fluent $data): void
    {
        DB::transaction(function () use ($organization, $data): void {
            $organization->title   = $data->title;
            $organization->cac     = $data->cac;
            $organization->email   = $data->email;
            $organization->phone   = $data->phone;
            $organization->website = $data->website;
            $organization->save();
            app(AddressService::class)->save($organization, $data->only(["street", "city", "area_id"]));
        });
    }
}
