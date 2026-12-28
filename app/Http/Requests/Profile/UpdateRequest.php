<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\ValidatesAddress;
use App\Models\User;
use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
{
    use RequestTrait;
    use ValidatesAddress;

    public function authorize(): bool
    {
        return $this->user()?->isSuspended() === false;
    }

    public function rules(): array
    {
        $user = $this->user();

        return [
            ...($this->has("address") ? $this->addressRules() : []),
            ...($this->has("organization") ? [
                "organization"    => ["required", "array:id,address"],
                "organization.id" => ["bail", "required", "ulid", Rule::exists("organization_user", "organization_id")->where("user_id", $user->id)],
                ...$this->addressRules("organization.address"),
            ] : []),
            "firstname"  => ["required", "string", "max:255"],
            "lastname"   => ["required", "string", "max:255"],
            "phone"      => [
                "present", "nullable", "string", "regex:/^\+[1-9]\d{7,14}$/",
                Rule::unique(User::class, "phone")->ignore($user),
                Rule::when(! $user->email, ["required", Rule::in([$user->phone])]),
            ],
        ];
    }

    public function attributes(): array
    {
        return ["firstname" => "first name", "lastname" => "last name", "phone" => "phone number"];
    }
}
