<?php

namespace App\Http\Requests;

use Closure;

trait ValidatesBoundary
{
    protected function boundaryRules(string $key): array
    {
        return [
            $key                          => ["required", "array"],
            "{$key}.type"                 => ["required", "in:Feature"],
            "{$key}.geometry"             => ["required", "array:type,coordinates"],
            "{$key}.geometry.type"        => ["required", "in:Polygon"],
            "{$key}.geometry.coordinates" => ["bail", "required", "array", "list", function (string $attribute, array $rings, Closure $fail): void {
                foreach ($rings as $ring) {
                    if (! is_array($ring) || ! array_is_list($ring) || count($ring) < 4 || $ring[0] != end($ring)) {
                        $fail("The boundary must be a closed polygon.");

                        return;
                    }

                    foreach ($ring as $point) {
                        if (! is_array($point) || ! array_is_list($point) || count($point) !== 2
                            || (! is_float($point[0]) && ! is_int($point[0])) || abs($point[0]) > 180
                            || (! is_float($point[1]) && ! is_int($point[1])) || abs($point[1]) > 90) {
                            $fail("Use valid longitude and latitude coordinates for the boundary.");

                            return;
                        }
                    }
                }
            }],
        ];
    }
}
