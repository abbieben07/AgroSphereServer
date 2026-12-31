<?php

namespace App\Http\Resources\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            "id"            => $this->id,
            "fullname"      => $this->fullname,
            "email"         => $this->email,
            "organizations" => $this->whenCounted("organizations"),
            "farms"         => $this->whenCounted("farms"),
            "firstname"     => $this->firstname,
            "lastname"      => $this->lastname,
            "phone"         => $this->whenHas("phone"),
            "single"        => route("user.page.single", $this->resource),
            "update"        => route("user.page.update", $this->resource),
        ];
    }
}
