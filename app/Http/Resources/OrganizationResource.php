<?php

namespace App\Http\Resources;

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
            "phone"   => $this->phone,
            "website" => $this->website,
            "address" => $this->whenLoaded("address", fn () => $this->address->toResource()),
        ];
    }
}
