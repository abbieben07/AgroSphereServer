<?php

namespace App\Http\Requests\Admin\Plot;

use App\Enums\Plot\Soil;
use App\Http\Requests\ValidatesBoundary;
use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateRequest extends FormRequest
{
    use RequestTrait;
    use ValidatesBoundary;

    public function authorize(): bool
    {
        return $this->user("admin") !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input("boundary"))) {
            $geometry = json_decode($this->input("boundary"), true);
            if (is_array($geometry)) {
                $this->merge(["boundary" => ["type" => "Feature", "geometry" => $geometry["geometry"] ?? $geometry]]);
            }
        }
    }

    public function rules(): array
    {
        return [
            "title"   => ["required", "string", "max:255"],
            "farm_id" => ["required", "integer", Rule::exists("farms", "id")->withoutTrashed()],
            "soil"    => ["required", Rule::enum(Soil::class)],
            ...($this->filled("boundary") ? $this->boundaryRules("boundary") : ["boundary" => ["nullable"]]),
        ];
    }

    public function messages(): array
    {
        return [
            "farm_id.exists" => "Select an existing farm.",
            "boundary.array" => "Enter a valid GeoJSON polygon or polygon feature.",
        ];
    }
}
