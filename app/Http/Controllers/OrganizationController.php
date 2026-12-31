<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\Organization\CreateRequest;
use App\Http\Requests\Admin\Organization\UpdateRequest;
use App\Http\Resources\Admin\OrganizationResource;
use App\Models\Organization;
use App\Services\Admin\OrganizationService;
use App\Services\StateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class OrganizationController extends Controller
{
    public function __construct(private OrganizationService $organizationService) {}

    public function groupPage(): Response
    {
        return inertia("organization/Group");
    }

    public function singlePage(Organization $organization): Response
    {
        return inertia("organization/Single", [
            "organization" => $organization->load("address.area")->loadCount(["users", "farms"])->toResource(OrganizationResource::class),
        ]);
    }

    public function createPage(): Response
    {
        return inertia("organization/Create", [
            "states" => app(StateService::class)->group(true),
        ]);
    }

    public function updatePage(Organization $organization): Response
    {
        return inertia("organization/Update", [
            "organization" => $organization->load("address.area")->loadCount(["users", "farms"])->toResource(OrganizationResource::class),
            "states"       => app(StateService::class)->group(true),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        return $this->organizationService->datatable($request);
    }

    public function create(CreateRequest $request): JsonResponse
    {
        $organization = new Organization;
        $this->organizationService->create($organization, $request->fluentValidated());

        return response()->json(["organization" => $organization->toResource(OrganizationResource::class)], 201);
    }

    public function update(UpdateRequest $request, Organization $organization): JsonResponse
    {
        $this->organizationService->update($organization, $request->fluentValidated());

        return response()->json(["organization" => $organization->toResource(OrganizationResource::class)]);
    }
}
