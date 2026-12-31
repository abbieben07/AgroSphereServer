<?php

namespace App\Http\Requests\API\Auth;

use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;
use Propaganistas\LaravelPhone\PhoneNumber;

class RegistrationContactRequest extends FormRequest
{
    use RequestTrait;

    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        if (is_string($this->input("email"))) {
            $this->merge(["email" => strtolower($this->input("email"))]);
        }

        if (is_string($this->input("phone"))) {
            $phone = new PhoneNumber($this->input("phone"), "NG");

            if ($phone->isValid()) {
                $this->merge(["phone" => $phone->formatE164()]);
            }
        }
    }

    public function rules(): array
    {
        $register = $this->routeIs("api.register");
        $email    = $this->input("channel") === "email";

        return [
            "challenge_id"       => $this->routeIs("api.register.verify") ? ["required", "string", "size:64"] : ["missing"],
            "verification_token" => ["missing"],
            "channel"            => ["sometimes", "required", "in:phone,email"],
            "phone"              => ["bail", $register || ! $email ? "required" : "sometimes", "string", "phone:AUTO,NG", "unique:users,phone"],
            "email"              => ["bail", $register || $email ? "required" : "sometimes", "string", "email", "max:255", "unique:users,email"],
            "code"               => $this->routeIs("api.register.verify") ? ["required", "string", "digits:6"] : ["missing"],
        ];
    }

    public function messages(): array
    {
        return ["phone.phone" => "Enter a valid phone number.", "code.digits" => "Enter the six-digit code."];
    }
}
