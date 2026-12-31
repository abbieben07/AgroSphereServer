<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\CreateRequest;
use App\Http\Requests\Farm\UpdateRequest;
use App\Http\Resources\FarmResource;
use App\Models\Farm;
use App\Services\FarmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FarmController extends Controller
{
    public function __construct(private FarmService $farmService) {}

    public function group(Request $request): JsonResponse
    {
        abort_unless($request->user()->can("viewAny", Farm::class), 403);

        $farms = $this->farmService->group();

        return response()->json([
            "farms"        => FarmResource::collection($farms->items()),
            "current_page" => $farms->currentPage(),
            "last_page"    => $farms->lastPage(),
            "total"        => $farms->total(),
        ]);
    }

    public function table(Request $request): JsonResponse
    {
        // abort_unless($request->user()->can("viewAny", Farm::class), 403);

        return Farm::toDatatable($request);
    }

    public function create(CreateRequest $request): JsonResponse
    {
        $farm = new Farm;

        $this->farmService->create($farm, $request->fluentValidated());

        return response()->json([
            "farm" => $this->farmService->single($farm)->toResource(),
        ], 201);
    }

    public function single(Request $request, Farm $farm): JsonResponse
    {
        abort_unless($request->user()->can("view", $farm), 403);

        return response()->json([
            "farm" => $this->farmService->single($farm)->toResource(),
        ]);
    }

    public function update(UpdateRequest $request, Farm $farm): JsonResponse
    {
        $this->farmService->update($farm, $request->fluentValidated());

        return response()->json([
            "farm" => $this->farmService->single($farm)->toResource(),
        ]);
    }
}
