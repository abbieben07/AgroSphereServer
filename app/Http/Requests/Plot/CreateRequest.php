<?php

namespace App\Http\Requests\Plot;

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
        return $this->user()->can("update", $this->route("farm"));
    }

    public function rules(): array
    {
        $code = Rule::unique("plots", "code")->where("farm_id", $this->route("farm")->id);
        if ($this->route("plot")) {
            $code->ignore($this->route("plot"));
        }

        return [
            "farm_id"       => ["missing"],
            "name"          => ["required", "string", "max:255"],
            "code"          => ["bail", "required", "string", "max:255", $code],
            "soil_type"     => ["nullable", Rule::enum(Soil::class)],
            "drainage_type" => ["nullable", "string", "max:255"],
            "elevation"     => ["nullable", "numeric", "decimal:0,3", "between:-999999999.999,999999999.999"],
            "slope"         => ["nullable", "numeric", "decimal:0,3", "between:0,99999.999"],
            ...$this->boundaryRules("boundary"),
        ];
    }
}
