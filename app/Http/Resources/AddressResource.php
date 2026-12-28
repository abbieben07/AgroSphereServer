<?php

namespace App\Http\Resources;

use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Address */
class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            "street"   => $this->street,
            "city"     => $this->city,
            "area_id"  => $this->area_id,
            "state_id" => $this->state_id,
            "area"     => $this->area?->label,
            "state"    => $this->state?->label,
        ];
    }
}
