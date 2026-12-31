<?php

namespace App\Http\Resources;

use App\Models\Plot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Plot */
class PlotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            "id"            => $this->id,
            "farm_id"       => $this->farm_id,
            "name"          => $this->name,
            "code"          => $this->code,
            "soil_type"     => $this->soil_type,
            "drainage_type" => $this->drainage_type,
            "elevation"     => $this->elevation,
            "slope"         => $this->slope,
            "area"          => $this->whenHas("size_ha", fn ($size) => $size, fn () => $this->area),
            "boundary"      => $this->whenHas("boundary", fn ($boundary) => $boundary === null ? null : [
                "type"       => "Feature",
                "properties" => (object) [],
                "geometry"   => $boundary,
            ]),
            "can_update"    => $request->user()->can("update", $request->route("farm")),
        ];
    }
}
