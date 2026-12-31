<?php

namespace App\Http\Requests\Admin\Farm;

use App\Http\Requests\ValidatesBoundary;
use App\Traits\RequestTrait;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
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
        if (is_string($this->input("location"))) {
            $geometry = json_decode($this->input("location"), true);
            if (is_array($geometry)) {
                $this->merge(["location" => ["type" => "Feature", "geometry" => $geometry["geometry"] ?? $geometry]]);
            }
        }
    }

    public function rules(): array
    {
        return [
            "title"      => ["bail", "required", "string", "max:255", function (string $attribute, string $value, Closure $fail): void {
                if (in_array(Str::slug($value), ["", "create", "datatable"], true)) {
                    $fail("Choose another farm title so the farm has a unique page address.");
                }
            }],
            "owner_type" => ["required", "in:user,organization"],
            "owner_id"   => ["required", "integer", $this->input("owner_type") === "organization" ? Rule::exists("organizations", "id") : Rule::exists("users", "id")->withoutTrashed()],
            "area_id"    => ["required", "ulid", Rule::exists("areas", "id")->where("enabled", true)],
            "street"     => ["nullable", "required_with:city", "string", "max:500"],
            "city"       => ["nullable", "required_with:street", "string", "max:255"],
            ...$this->boundaryRules("location"),
        ];
    }

    public function messages(): array
    {
        return [
            "owner_id.exists" => "Select an existing owner.",
            "location.array"  => "Enter a valid GeoJSON polygon or polygon feature.",
        ];
    }
}
