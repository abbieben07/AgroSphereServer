<?php

namespace App\Http\Controllers;

use App\Enums\Plot\Soil;
use App\Http\Requests\Admin\Plot\CreateRequest;
use App\Http\Requests\Admin\Plot\UpdateRequest;
use App\Http\Resources\Admin\PlotResource;
use App\Models\Farm;
use App\Models\Plot;
use App\Services\Admin\PlotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class PlotController extends Controller
{
    public function __construct(private PlotService $plotService) {}

    public function groupPage(): Response
    {
        return inertia("plot/Group");
    }

    public function singlePage(Plot $plot): Response
    {
        return inertia("plot/Single", [
            "plot" => $plot->load("farm:id,title")->loadCount("cultivations")->toResource(PlotResource::class),
        ]);
    }

    public function createPage(): Response
    {
        return inertia("plot/Create", [
            "soils" => Soil::asSelectArray(),
            "farms" => Farm::query()->orderBy("title")->get(["id", "title"]),
        ]);
    }

    public function updatePage(Plot $plot): Response
    {
        return inertia("plot/Update", [
            "plot"  => $plot->load("farm:id,title")->loadCount("cultivations")->toResource(PlotResource::class),
            "soils" => Soil::asSelectArray(),
            "farms" => Farm::query()->orderBy("title")->get(["id", "title"]),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        return $this->plotService->datatable($request);
    }

    public function create(CreateRequest $request): JsonResponse
    {
        $plot = new Plot;
        $this->plotService->create($plot, $request->fluentValidated());

        return response()->json(["plot" => $plot->toResource(PlotResource::class)], 201);
    }

    public function update(UpdateRequest $request, Plot $plot): JsonResponse
    {
        $this->plotService->update($plot, $request->fluentValidated());

        return response()->json(["plot" => $plot->toResource(PlotResource::class)]);
    }
}
