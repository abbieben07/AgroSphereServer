<?php

namespace App\Http\Requests\Auth;

use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;
use Propaganistas\LaravelPhone\PhoneNumber;

class RegistrationPhoneRequest extends FormRequest
{
    use RequestTrait;

    public function authorize(): bool
    {
        return auth()->guest();
    }

    public function prepareForValidation(): void
    {
        if (is_string($this->input("phone"))) {
            $phone = new PhoneNumber($this->input("phone"), "NG");

            if ($phone->isValid()) {
                $this->merge(["phone" => $phone->formatE164()]);
            }
        }
    }

    public function rules(): array
    {
        return [
            "phone" => ["bail", "required", "string", "phone:AUTO,NG", "unique:users,phone"],
            "code"  => $this->routeIs("auth.ajax.register.verify") ? ["required", "string", "digits:6"] : ["missing"],
        ];
    }

    public function messages(): array
    {
        return ["phone.phone" => "Enter a valid phone number.", "code.digits" => "Enter the six-digit code."];
    }
}
