<?php

namespace App\Services\Admin;

use App\Custom\Datatable;
use App\Http\Resources\Admin\PlotResource;
use App\Models\Plot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Fluent;

class PlotService
{
    public function datatable(Request $request): JsonResponse
    {
        $query = Plot::query()->select(["id", "title", "farm_id", "soil"])->with("farm:id,title")->withCount("cultivations");

        return Datatable::records($request, $query, ["title", "soil"], PlotResource::class);
    }

    public function create(Plot &$plot, Fluent $data): void
    {
        $this->update($plot, $data);
    }

    public function update(Plot &$plot, Fluent $data): void
    {
        $plot->title    = $data->title;
        $plot->soil     = $data->soil;
        $plot->boundary = $data->boundary;
        $plot->farm()->associate($data->farm_id);
        $plot->save();
    }
}
