<?php

namespace App\Http\Requests\API\Auth;

use App\Traits\RequestTrait;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends RegistrationContactRequest
{
    use RequestTrait;

    public function authorize(): bool
    {
        return auth()->guest();
    }

    public function rules(): array
    {
        $profile = $this->hasAny(["farmer_type", "gid_type", "gid", "address", "organization", "verification_token", "channel"]);

        return [
            "firstname"         => ["required", "string", "max:255"],
            "lastname"          => ["required", "string", "max:255"],
            "email"             => ["required", "email", "unique:users,email"],
            "phone"             => ["required", "phone", "unique:users,phone"],
            "password"          => ["required", "string", "confirmed", Password::defaults()],
        ];
    }
}
