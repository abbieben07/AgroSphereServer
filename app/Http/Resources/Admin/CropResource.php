<?php

namespace App\Http\Resources\Admin;

use App\Models\Crop;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Crop */
class CropResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            "id"                     => $this->id,
            "name"                   => $this->name,
            "code"                   => $this->code,
            "scientific_name"        => $this->scientific_name,
            "category_label"         => $this->category?->label(),
            "lifecycle_label"        => $this->lifecycle?->label(),
            "varieties"              => $this->whenCounted("varieties"),
            "family"                 => $this->whenHas("family"),
            "genus"                  => $this->genus,
            "species"                => $this->species,
            "category"               => $this->category,
            "lifecycle"              => $this->lifecycle,
            "photosynthetic_pathway" => $this->whenHas("photosynthetic_pathway"),
            "germination_days"       => $this->whenHas("germination_days"),
            "maturity_days"          => $this->whenHas("maturity_days"),
            "description"            => $this->whenHas("description"),
            "pathway_label"          => $this->whenHas("photosynthetic_pathway", fn () => $this->photosynthetic_pathway?->label()),
            "single"                 => route("crop.page.single", $this->resource),
            "update"                 => route("crop.page.update", $this->resource),
        ];
    }
}
