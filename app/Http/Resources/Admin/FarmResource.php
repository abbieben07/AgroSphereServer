<?php

namespace App\Http\Resources\Admin;

use App\Models\Farm;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Farm */
class FarmResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            "id"         => $this->id,
            "slug"       => $this->slug,
            "title"      => $this->title,
            "area"       => $this->whenLoaded("area", fn () => $this->area->label),
            "plots"      => $this->whenCounted("plots"),
            "owner_type" => $this->whenLoaded("farmable", fn () => $this->farmable instanceof User ? "user" : "organization"),
            "owner_id"   => $this->whenHas("farmable_id"),
            "area_id"    => $this->area_id,
            "street"     => $this->whenLoaded("address", fn () => $this->address->street),
            "city"       => $this->whenLoaded("address", fn () => $this->address->city),
            "location"   => $this->whenHas("location"),
            "owner"      => $this->whenLoaded("farmable", fn () => $this->farmable instanceof User ? $this->farmable->fullname : $this->farmable?->title),
            "single"     => route("farm.page.single", $this->resource),
            "update"     => route("farm.page.update", $this->resource),
        ];
    }
}
