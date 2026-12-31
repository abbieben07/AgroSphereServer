<?php

namespace App\Services;

use App\Http\Resources\PlotResource;
use App\Models\Farm;
use App\Models\Plot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;
use Illuminate\Validation\ValidationException;

class PlotService extends Service
{
    public function table(Farm $farm, Request $request): array
    {
        $plots  = $farm->plots();
        $total  = $plots->count();
        $search = $request->string("search.value")->trim();

        if ($search->isNotEmpty()) {
            $plots->where(function (Builder $query) use ($search): void {
                $query->whereLike("name", "%{$search}%")->orWhereLike("code", "%{$search}%");
            });
        }

        $filtered = $search->isEmpty() ? $total : $plots->count();
        $index    = $request->integer("order.0.column");
        $column   = $request->input("columns.{$index}.name") === "code" ? "code" : "name";
        $order    = $request->input("order.0.dir") === "desc" ? "desc" : "asc";

        $plots->select(["id", "name", "code", "soil_type", "drainage_type", "elevation", "slope", "farm_id"])
            ->selectRaw("ST_Area(boundary::geography) / 10000 AS size_ha")
            ->orderBy($column, $order)->orderBy("id")
            ->skip(max(0, $request->integer("start")))->take(min(100, max(1, $request->integer("length", 10))));

        return [
            "draw"            => $request->integer("draw"),
            "recordsTotal"    => $total,
            "recordsFiltered" => $filtered,
            "data"            => PlotResource::collection($plots->get()),
        ];
    }

    public function create(Plot &$plot, Farm $farm, Fluent $data): void
    {
        $plot->farm()->associate($farm);
        $this->update($plot, $data);
    }

    public function update(Plot &$plot, Fluent $data): void
    {
        $geometry = json_encode($data->boundary["geometry"], JSON_THROW_ON_ERROR);
        if (! DB::scalar("SELECT ST_IsValid(ST_GeomFromGeoJSON(?))", [$geometry])) {
            throw ValidationException::withMessages(["boundary" => "Draw a valid polygon without crossing edges."]);
        }

        $plot->name          = $data->name;
        $plot->code          = $data->code;
        $plot->soil_type     = $data->soil_type;
        $plot->drainage_type = $data->drainage_type;
        $plot->elevation     = $data->elevation;
        $plot->slope         = $data->slope;
        $plot->boundary      = $data->boundary;

        $plot->save();
    }
}
