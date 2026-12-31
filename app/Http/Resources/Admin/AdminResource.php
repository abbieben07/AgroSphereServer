<?php

namespace App\Http\Resources\Admin;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Admin */
class AdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            "id"         => $this->id,
            "fullname"   => $this->fullname,
            "email"      => $this->email,
            "role_label" => $this->role->label(),
            "status"     => $this->isSuspended() ? "Suspended" : "Active",
            "firstname"  => $this->firstname,
            "lastname"   => $this->lastname,
            "role"       => $this->role,
            "single"     => route("admin.page.single", $this->resource),
            "update"     => route("admin.page.update", $this->resource),
        ];
    }
}
