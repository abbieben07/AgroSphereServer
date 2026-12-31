<?php

namespace App\Http\Requests\Farm;

use App\Enums\FarmStatus;
use Illuminate\Validation\Rule;

class UpdateRequest extends CreateRequest
{
    public function authorize(): bool
    {
        return $this->user()->can("update", $this->route("farm"));
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            "status" => ["required", Rule::enum(FarmStatus::class)],
        ];
    }
}
