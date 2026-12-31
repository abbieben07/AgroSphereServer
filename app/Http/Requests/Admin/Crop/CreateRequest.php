<?php

namespace App\Http\Requests\Admin\Crop;

use App\Enums\Crop\Category;
use App\Enums\Crop\Lifecycle;
use App\Enums\Crop\Pathway;
use App\Traits\RequestTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateRequest extends FormRequest
{
    use RequestTrait;

    public function authorize(): bool
    {
        return $this->user("admin") !== null;
    }

    public function rules(): array
    {
        return [
            "name"                   => ["required", "string", "max:255"],
            "code"                   => ["required", "string", "max:255", Rule::unique("crops", "code")->ignore($this->route("crop"))],
            "family"                 => ["nullable", "string", "max:255"],
            "genus"                  => ["nullable", "string", "max:255"],
            "species"                => ["nullable", "string", "max:255"],
            "category"               => ["nullable", Rule::enum(Category::class)],
            "lifecycle"              => ["nullable", Rule::enum(Lifecycle::class)],
            "photosynthetic_pathway" => ["nullable", Rule::enum(Pathway::class)],
            "germination_days"       => ["nullable", "integer", "min:0", "max:2147483647"],
            "maturity_days"          => ["nullable", "integer", "min:0", "max:2147483647"],
            "description"            => ["nullable", "string"],
        ];
    }

    public function messages(): array
    {
        return [
            "code.unique" => "This crop code is already in use.",
        ];
    }
}
