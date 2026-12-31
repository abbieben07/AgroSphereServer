<?php

namespace App\Http\Resources\Admin;

use App\Enums\Plot\Soil;
use App\Models\Plot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Plot */
class PlotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            "id"           => $this->id,
            "title"        => $this->title,
            "farm"         => $this->whenLoaded("farm", fn () => $this->farm?->title),
            "soil_label"   => Soil::from($this->soil)->label(),
            "cultivations" => $this->whenCounted("cultivations"),
            "farm_id"      => $this->farm_id,
            "soil"         => $this->soil,
            "boundary"     => $this->whenHas("boundary"),
            "single"       => route("plot.page.single", $this->resource),
            "update"       => route("plot.page.update", $this->resource),
        ];
    }
}
