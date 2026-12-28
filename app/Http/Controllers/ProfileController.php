<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\ConvertRequest;
use App\Http\Requests\Profile\UpdateRequest;
use App\Http\Resources\OrganizationResource;
use App\Services\AddressService;
use App\Services\OrganizationService;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(private ProfileService $profileService) {}

    public function profilePage(Request $request, AddressService $addresses): Response
    {
        $user = $request->user()->load(["individual", "address.area", "address.state", "organizations.address.area", "organizations.address.state"]);

        $canConvert = $user->canConvertToOrganization();

        return inertia("profile/Profile", [
            "canConvert"    => $canConvert,
            "address"       => $user->address?->toResource(),
            "states"        => $canConvert ? $addresses->states() : [],
            "organizations" => OrganizationResource::collection($user->organizations),
        ]);
    }

    public function convert(ConvertRequest $request, OrganizationService $service): RedirectResponse
    {
        $service->convert(fluent($request->safe()->only(["title", "cac", "address"])));

        return to_route("profile.page.single")->with("message", "Your account has been converted to an organisation account.");
    }

    public function profileUpdatePage(Request $request, AddressService $addresses): Response
    {
        $user = $request->user()->load(["address.area", "address.state", "organizations.address.area", "organizations.address.state"]);

        return inertia("profile/Update", [
            "states"       => $addresses->states(),
            "address"      => $user->address?->toResource(),
            "organization" => $user->organization?->toResource(),
        ]);
    }

    public function profileUpdate(UpdateRequest $request): JsonResponse|RedirectResponse
    {
        $user = $this->profileService->updateProfile($request->fluentValidated());

        return $request->expectsJson() ? response()->json(["action" => true, "user" => $user->toResource()]) : to_route("profile.page.single")->with("message", "Profile updated.");
    }
}
