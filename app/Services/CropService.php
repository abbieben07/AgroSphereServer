<?php

namespace App\Services;

use App\Custom\Datatable;
use App\Http\Resources\Admin\CropResource;
use App\Models\Crop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Fluent;

class CropService
{
    public function datatable(Request $request): JsonResponse
    {
        $query = Crop::query()->select(["id", "name", "code", "genus", "species", "category", "lifecycle"])->withCount("varieties");

        return Datatable::records($request, $query, ["name", "code", "genus", "species", "category", "lifecycle"], CropResource::class);
    }

    public function create(Crop &$crop, Fluent $data): void
    {
        $this->update($crop, $data);
    }

    public function update(Crop &$crop, Fluent $data): void
    {
        $crop->name                   = $data->name;
        $crop->code                   = $data->code;
        $crop->family                 = $data->family;
        $crop->genus                  = $data->genus;
        $crop->species                = $data->species;
        $crop->category               = $data->category;
        $crop->lifecycle              = $data->lifecycle;
        $crop->photosynthetic_pathway = $data->photosynthetic_pathway;
        $crop->germination_days       = $data->germination_days;
        $crop->maturity_days          = $data->maturity_days;
        $crop->description            = $data->description;
        $crop->save();
    }
}
