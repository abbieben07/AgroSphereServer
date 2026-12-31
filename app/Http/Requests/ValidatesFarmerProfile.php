<?php

namespace App\Http\Requests;

use App\Enums\User\GidType;
use App\Enums\User\Type;
use Illuminate\Validation\Rule;

trait ValidatesFarmerProfile
{
    use ValidatesAddress;

    protected function farmerProfileRules(): array
    {
        return [
            "farmer_type"          => ["required", Rule::in([Type::INDIVIDUAL->value])],
            "organization_id"      => ["missing"],
            "organization"         => ["missing"],
            "role"                 => ["missing"],
            "gid_type"             => ["required", Rule::enum(GidType::class)],
            "gid"                  => ["required", "string", "max:64", Rule::when($this->input("gid_type") === GidType::NIN->value, ["regex:/^[0-9]{11}$/"])],
            ...$this->addressRules(),
        ];
    }

    protected function farmerProfileAttributes(): array
    {
        return [
            "gid_type"             => "government ID type",
            "gid"                  => "government ID number",
        ];
    }

    protected function farmerProfileMessages(): array
    {
        return ["gid.regex" => "Enter all 11 digits of your NIN."];
    }
}
