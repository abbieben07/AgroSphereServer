<?php

namespace App\Http\Controllers;

use App\Enums\Crop\Category;
use App\Enums\Crop\Lifecycle;
use App\Enums\Crop\Pathway;
use App\Http\Requests\Admin\Crop\CreateRequest;
use App\Http\Requests\Admin\Crop\UpdateRequest;
use App\Http\Resources\Admin\CropResource;
use App\Models\Crop;
use App\Services\CropService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class CropController extends Controller
{
    public function __construct(private CropService $cropService) {}

    public function groupPage(): Response
    {
        return inertia("crop/Group");
    }

    public function singlePage(Crop $crop): Response
    {
        return inertia("crop/Single", [
            "crop" => $crop->loadCount("varieties")->toResource(CropResource::class),
        ]);
    }

    public function createPage(): Response
    {
        return inertia("crop/Create", [
            "categories" => Category::asSelectArray(),
            "lifecycles" => Lifecycle::asSelectArray(),
            "pathways"   => Pathway::asSelectArray(),
        ]);
    }

    public function updatePage(Crop $crop): Response
    {
        return inertia("crop/Update", [
            "crop"       => $crop->loadCount("varieties")->toResource(CropResource::class),
            "categories" => Category::asSelectArray(),
            "lifecycles" => Lifecycle::asSelectArray(),
            "pathways"   => Pathway::asSelectArray(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        return $this->cropService->datatable($request);
    }

    public function create(CreateRequest $request): JsonResponse
    {
        $crop = new Crop;
        $this->cropService->create($crop, $request->fluentValidated());

        return response()->json(["crop" => $crop->toResource(CropResource::class)], 201);
    }

    public function update(UpdateRequest $request, Crop $crop): JsonResponse
    {
        $this->cropService->update($crop, $request->fluentValidated());

        return response()->json(["crop" => $crop->toResource(CropResource::class)]);
    }
}
