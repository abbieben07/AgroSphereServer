<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\Farm\CreateRequest;
use App\Http\Requests\Admin\Farm\UpdateRequest;
use App\Http\Resources\Admin\FarmResource;
use App\Models\Farm;
use App\Models\Organization;
use App\Models\User;
use App\Services\Admin\FarmService;
use App\Services\StateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class FarmController extends Controller
{
    public function __construct(private FarmService $farmService) {}

    public function groupPage(): Response
    {
        return inertia("farm/Group");
    }

    public function singlePage(Farm $farm): Response
    {
        return inertia("farm/Single", [
            "farm" => $farm->load(["area", "farmable", "address"])->loadCount("plots")->toResource(FarmResource::class),
        ]);
    }

    public function createPage(): Response
    {
        return inertia("farm/Create", [
            "states"        => app(StateService::class)->group(true),
            "users"         => User::query()->orderBy("lastname")->get(["id", "firstname", "lastname"])->map(fn (User $user): array => ["id" => $user->id, "name" => $user->fullname]),
            "organizations" => Organization::query()->orderBy("title")->get(["id", "title"]),
        ]);
    }

    public function updatePage(Farm $farm): Response
    {
        return inertia("farm/Update", [
            "farm"          => $farm->load(["area", "farmable", "address"])->loadCount("plots")->toResource(FarmResource::class),
            "states"        => app(StateService::class)->group(true),
            "users"         => User::query()->orderBy("lastname")->get(["id", "firstname", "lastname"])->map(fn (User $user): array => ["id" => $user->id, "name" => $user->fullname]),
            "organizations" => Organization::query()->orderBy("title")->get(["id", "title"]),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        return $this->farmService->datatable($request);
    }

    public function create(CreateRequest $request): JsonResponse
    {
        $farm = new Farm;
        $this->farmService->create($farm, $request->fluentValidated());

        return response()->json(["farm" => $farm->toResource(FarmResource::class)], 201);
    }

    public function update(UpdateRequest $request, Farm $farm): JsonResponse
    {
        $this->farmService->update($farm, $request->fluentValidated());

        return response()->json(["farm" => $farm->toResource(FarmResource::class)]);
    }
}
