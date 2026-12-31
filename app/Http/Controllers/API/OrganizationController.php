<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\CreateRequest;
use App\Models\Organization;
use App\Services\OrganizationService;
use Illuminate\Http\JsonResponse;

class OrganizationController extends Controller
{
    public function __construct(private OrganizationService $organizationService) {}

    public function create(CreateRequest $request): JsonResponse
    {
        $organization = new Organization;

        $this->organizationService->create($organization, $request->fluentValidated());

        return response()->json([
            "organization" => $organization->load(["address.area", "address.state"])->toResource(),
            "user"         => $request->user()->load("organizations")->toResource(),
        ], 201);
    }
}
