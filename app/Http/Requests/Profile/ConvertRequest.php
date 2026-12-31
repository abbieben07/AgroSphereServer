<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Organization\CreateRequest;

class ConvertRequest extends CreateRequest
{
    public function authorize(): bool
    {
        return $this->user()->canConvertToOrganization();
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            "current_password" => ["required", "string", "current_password"],
            "confirmation"     => ["accepted"],
        ];
    }
}
