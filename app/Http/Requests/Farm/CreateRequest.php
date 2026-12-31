<?php

namespace App\Http\Requests\Farm;

use App\Http\Requests\ValidatesAddress;
use App\Http\Requests\ValidatesBoundary;
use App\Models\Farm;
use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;

class CreateRequest extends FormRequest
{
    use RequestTrait;
    use ValidatesAddress;
    use ValidatesBoundary;

    public function authorize(): bool
    {
        return $this->user()->can("create", Farm::class);
    }

    public function rules(): array
    {
        return [
            "name"                          => ["required", "string", "max:255"],
            "type_code"                     => ["required", "in:crop"],
            "declared_area_ha"              => ["nullable", "numeric", "decimal:0,8", "gt:0", "lt:1000000000000"],
            ...($this->input("location.type") === "Feature" ? $this->boundaryRules("location") : [
                "location"           => ["required", "array:latitude,longitude"],
                "location.latitude"  => ["required", "numeric", "between:-90,90"],
                "location.longitude" => ["required", "numeric", "between:-180,180"],
            ]),
            "user_id"          => ["missing"],
            "organization_id"  => ["missing"],
            ...$this->addressRules(),
        ];
    }

    public function attributes(): array
    {
        return [
            "type_code"        => "farm type",
            "declared_area_ha" => "farm size in hectares",
            "location"         => "farm location",
        ];
    }
}
