<?php

namespace App\Http\Resources;

use App\Models\Farm;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Farm */
class FarmResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            "id"               => $this->id,
            "code"             => $this->code,
            "size_ha"          => $this->size_ha,
            "name"             => $this->name,
            "type_code"        => $this->type_code,
            "status"           => $this->status,
            "organization"     => $this->organization?->title,
            "state"            => $this->state->label,
            "state_id"         => $this->state->id,
            "area"             => $this->area->label,
            "area_id"          => $this->area->id,
            "address"          => $this->whenLoaded("address", fn () => $this->address->toResource()),
            "declared_area_ha" => $this->declared_area_ha,
            "lat"              => $this->lat,
            "lon"              => $this->lon,
            "mapped_area_ha"   => $this->whenHas("mapped_area_ha"),
            "location"         => $this->whenHas("location", fn () => $this->location === null ? null : [
                "type"       => "Feature",
                "properties" => (object) [],
                "geometry"   => $this->boundary,
            ]),
            "can_update"       => $request->user()->can("update", $this->resource),
        ];
    }
}
