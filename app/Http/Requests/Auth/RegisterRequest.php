<?php

namespace App\Http\Requests\Auth;

use App\Enums\User\GidType;
use App\Enums\User\Type;
use App\Http\Requests\ValidatesAddress;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends RegistrationPhoneRequest
{
    use ValidatesAddress;

    public function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if (is_string($this->input("email"))) {
            $this->merge(["email" => strtolower($this->input("email"))]);
        }

        if (is_string($this->input("organization.cac"))) {
            $this->merge(["organization" => [
                ...$this->input("organization"),
                "cac" => strtoupper($this->input("organization.cac")),
            ]]);
        }
    }

    public function rules(): array
    {
        $organization = $this->input("farmer_type") === Type::ORGANIZATIONAL->value;

        return [
            "farmer_type"          => ["required", Rule::enum(Type::class)],
            "organization_id"      => ["missing"],
            "role"                 => ["missing"],
            "firstname"            => ["required", "string", "max:255"],
            "lastname"             => ["required", "string", "max:255"],
            ...parent::rules(),
            "email"                => ["bail", "required", "email", "max:255", "unique:users,email"],
            "gid_type"             => ["required", Rule::enum(GidType::class)],
            "gid"                  => ["required", "string", "max:64", Rule::when($this->input("gid_type") === GidType::NIN->value, ["regex:/^[0-9]{11}$/"])],
            ...$this->addressRules(),
            "password"             => ["required", "string", "confirmed", Password::defaults()],
            "organization"         => [$organization ? "required" : "missing", "array:title,cac,address"],
            "organization.title"   => [Rule::requiredIf($organization), "string", "max:255"],
            "organization.cac"     => ["bail", Rule::requiredIf($organization), "string", "max:64", "unique:organizations,cac"],
            ...($organization ? $this->addressRules("organization.address") : []),
        ];
    }

    public function attributes(): array
    {
        return [
            "firstname"            => "first name",
            "lastname"             => "last name",
            "gid_type"             => "government ID type",
            "gid"                  => "government ID number",
            "organization.title"   => "organisation name",
            "organization.cac"     => "CAC number",
            "organization.address" => "organisation address",
        ];
    }

    public function messages(): array
    {
        return ["gid.regex" => "Enter all 11 digits of your NIN.", "phone.phone" => "Enter a valid phone number."];
    }
}
