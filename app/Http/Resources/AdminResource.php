<?php

namespace App\Http\Resources;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Admin */
class AdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            "role"      => $this->role,
            "id"        => $this->id,
            "firstname" => $this->firstname,
            "lastname"  => $this->lastname,
            "fullname"  => $this->fullname,
            "email"     => $this->email,
        ];
    }
}
