<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plot\CreateRequest;
use App\Http\Requests\Plot\UpdateRequest;
use App\Models\Farm;
use App\Models\Plot;
use App\Services\PlotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlotController extends Controller
{
    public function __construct(private PlotService $plotService) {}

    public function table(Request $request, Farm $farm): JsonResponse
    {
        abort_unless($request->user()->can("view", $farm), 403);

        return response()->json($this->plotService->table($farm, $request));
    }

    public function create(CreateRequest $request, Farm $farm): JsonResponse
    {
        $plot = new Plot;

        $this->plotService->create($plot, $farm, $request->fluentValidated());

        return response()->json(["plot" => $plot->toResource()], 201);
    }

    public function single(Request $request, Farm $farm, Plot $plot): JsonResponse
    {
        abort_unless($request->user()->can("view", $farm), 403);

        return response()->json([
            "farm" => $farm->load(["state", "area", "organization"])->toResource(),
            "plot" => $plot->toResource(),
        ]);
    }

    public function update(UpdateRequest $request, Farm $farm, Plot $plot): JsonResponse
    {
        $this->plotService->update($plot, $request->fluentValidated());

        return response()->json(["plot" => $plot->toResource()]);
    }
}
