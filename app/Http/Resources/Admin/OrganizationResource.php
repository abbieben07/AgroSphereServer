<?php

namespace App\Http\Resources\Admin;

use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Organization */
class OrganizationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            "id"      => $this->id,
            "title"   => $this->title,
            "cac"     => $this->cac,
            "email"   => $this->email,
            "users"   => $this->whenCounted("users"),
            "farms"   => $this->whenCounted("farms"),
            "phone"   => $this->whenHas("phone"),
            "website" => $this->whenHas("website"),
            "street"  => $this->whenLoaded("address", fn () => $this->address->street),
            "city"    => $this->whenLoaded("address", fn () => $this->address->city),
            "area_id" => $this->whenLoaded("address", fn () => $this->address->area_id),
            "area"    => $this->whenLoaded("address", fn () => $this->address->area?->label),
            "single"  => route("organization.page.single", $this->resource),
            "update"  => route("organization.page.update", $this->resource),
        ];
    }
}
