<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ConvertRequest;
use App\Http\Requests\Profile\SetupRequest;
use App\Http\Requests\Profile\UpdateRequest;
use App\Http\Resources\OrganizationResource;
use App\Services\OrganizationService;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function single(Request $request): JsonResponse
    {
        $user = $request->user()->load(["address.area", "address.state", "organizations.address.area", "organizations.address.state"]);

        return response()->json([
            "user"          => $user->toResource(),
            "address"       => $user->address?->toResource(),
            "organizations" => OrganizationResource::collection($user->organizations),
            "can_convert"   => $user->canConvertToOrganization(),
        ]);
    }

    public function setup(SetupRequest $request, ProfileService $service): JsonResponse
    {
        $user = $service->setup($request->fluentValidated());

        return response()->json(["user" => $user->toResource()]);
    }

    public function update(UpdateRequest $request, ProfileService $service): JsonResponse
    {
        $user = $service->updateProfile($request->fluentValidated());

        return response()->json(["user" => $user->toResource(), "verification_required" => $user->pendingContact()]);
    }

    public function convert(ConvertRequest $request, OrganizationService $organizationService): JsonResponse
    {
        $organization = $organizationService->convert($request->fluentValidated());

        return response()->json(["organization" => $organization->load(["address.area", "address.state"])->toResource()]);
    }
}
