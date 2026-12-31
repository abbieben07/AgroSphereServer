<?php

namespace App\Http\Requests\Organization;

use App\Http\Requests\ValidatesAddress;
use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;
use Propaganistas\LaravelPhone\PhoneNumber;

class CreateRequest extends FormRequest
{
    use RequestTrait;
    use ValidatesAddress;

    public function authorize(): bool
    {
        return $this->user()->canSetupProfile();
    }

    public function prepareForValidation(): void
    {
        if (is_string($this->input("cac"))) {
            $this->merge(["cac" => strtoupper($this->input("cac"))]);
        }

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
        return [
            "title"   => ["required", "string", "max:255"],
            "cac"     => ["bail", "required", "string", "regex:/^RC-[0-9]{7}$/", "unique:organizations,cac"],
            "email"   => ["bail", "required", "email", "max:255", "unique:organizations,email"],
            "phone"   => ["bail", "required", "string", "phone", "unique:organizations,phone"],
            "website" => ["nullable", "url:http,https", "max:255"],
            ...$this->addressRules(),
        ];
    }

    public function messages(): array
    {
        return ["cac.regex" => "Enter RC- followed by seven digits, e.g. RC-1234567."];
    }
}
