<?php

namespace App\Http\Requests;

use App\Models\Area;
use App\Models\State;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

trait ValidatesAddress
{
    protected function addressRules(string $key = "address"): array
    {
        return [
            $key            => ["required", "array:street,city,area_id,state_id"],
            "$key.street"   => ["required", "string", "max:500"],
            "$key.city"     => ["required", "string", "max:255"],
            "$key.state_id" => ["bail", "required", "ulid", Rule::exists(State::class, "id")->where("enabled", true)],
            "$key.area_id"  => ["bail", "required", "ulid", function (string $attribute, mixed $value, Closure $fail) use ($key): void {
                $state = $this->input("$key.state_id");
                if (! is_string($state) || ! Area::query()->whereKey($value)->where("enabled", true)
                    ->whereHas("state", fn (Builder $query) => $query->whereKey($state))->exists()) {
                    $fail("Select an area in the selected state.");
                }
            }],
        ];
    }
}
