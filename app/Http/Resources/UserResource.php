<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $type = $this->farmer_type;

        return [
            "id"                => $this->id,
            "firstname"         => $this->firstname,
            "lastname"          => $this->lastname,
            "fullname"          => $this->fullname,
            "phone"             => $this->phone,
            "email"             => $this->email,
            "phone_verified_at" => $this->phone_verified_at,
            "email_verified_at" => $this->email_verified_at,
            "type"              => $type,
            "farmer_type"       => $type,
        ];
    }
}
