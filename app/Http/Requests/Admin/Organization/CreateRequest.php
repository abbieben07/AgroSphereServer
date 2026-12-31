<?php

namespace App\Http\Requests\Admin\Organization;

use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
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

        if (is_string($this->cac)) {
            $this->merge(["cac" => strtoupper($this->cac)]);
        }
    }

    public function rules(): array
    {
        return [
            "title"   => ["required", "string", "max:255"],
            "cac"     => ["bail", "required", "string", "regex:/^RC-[0-9]{7}$/", Rule::unique("organizations", "cac")->ignore($this->route("organization"))],
            "email"   => ["bail", "required", "email", "max:255", Rule::unique("organizations", "email")->ignore($this->route("organization"))],
            "phone"   => ["bail", "required", "string", "phone:AUTO,NG", Rule::unique("organizations", "phone")->ignore($this->route("organization"))],
            "website" => ["nullable", "url:http,https", "max:255"],
            "street"  => ["required", "string", "max:500"],
            "city"    => ["required", "string", "max:255"],
            "area_id" => ["required", "ulid", Rule::exists("areas", "id")->where("enabled", true)],
        ];
    }

    public function messages(): array
    {
        return [
            "phone.phone" => "Enter a valid phone number.",
            "cac.regex"   => "Enter RC- followed by seven digits, e.g. RC-1234567.",
        ];
    }
}
