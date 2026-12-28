<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\ValidatesAddress;
use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;

class ConvertRequest extends FormRequest
{
    use RequestTrait;
    use ValidatesAddress;

    public function authorize(): bool
    {
        return $this->user()->canConvertToOrganization();
    }

    public function prepareForValidation(): void
    {
        if (is_string($this->input("cac"))) {
            $this->merge(["cac" => strtoupper($this->input("cac"))]);
        }
    }

    public function rules(): array
    {
        return [
            "title"            => ["required", "string", "max:255"],
            "cac"              => ["bail", "required", "string", "max:64", "unique:organizations,cac"],
            ...$this->addressRules(),
            "current_password" => ["required", "string", "current_password"],
            "confirmation"     => ["accepted"],
        ];
    }
}
