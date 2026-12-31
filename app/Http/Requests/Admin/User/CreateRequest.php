<?php

namespace App\Http\Requests\Admin\User;

use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Propaganistas\LaravelPhone\PhoneNumber;

class CreateRequest extends FormRequest
{
    use RequestTrait;

    public function authorize(): bool
    {
        return $this->user("admin") !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(["email" => strtolower($this->email)]);
        }

        if (is_string($this->phone)) {
            $phone = new PhoneNumber($this->phone, "NG");
            if ($phone->isValid()) {
                $this->merge(["phone" => $phone->formatE164()]);
            }
        }
    }

    public function rules(): array
    {
        return [
            "firstname" => ["required", "string", "max:255"],
            "lastname"  => ["required", "string", "max:255"],
            "email"     => ["bail", "required", "email", "max:255", Rule::unique("users", "email")->ignore($this->route("user"))],
            "phone"     => ["bail", "required", "string", "phone:AUTO,NG", Rule::unique("users", "phone")->ignore($this->route("user"))],
            "password"  => ["required", "string", "confirmed", Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            "phone.phone"        => "Enter a valid phone number.",
            "password.confirmed" => "The password confirmation does not match.",
        ];
    }
}
