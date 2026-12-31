<?php

namespace App\Casts;

use Brick\Geo\Io\EwkbReader;
use Brick\Geo\Io\EwkbWriter;
use Brick\Geo\Io\GeoJsonReader;
use Brick\Geo\Io\GeoJsonWriter;
use Brick\Geo\Polygon;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class GeoPolygonCast implements CastsAttributes
{
    public function __construct(private string $column = "boundary") {}

    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        $boundary = $attributes[$this->column] ?? null;

        if ($boundary === null) {
            return null;
        }

        $polygon = (new EwkbReader)->read(hex2bin($boundary));

        return json_decode((new GeoJsonWriter)->write($polygon), true, flags: JSON_THROW_ON_ERROR);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null) {
            return [$this->column => null];
        }

        $geometry = $value["geometry"] ?? $value;
        $polygon  = (new GeoJsonReader)->read(json_encode($geometry, JSON_THROW_ON_ERROR));

        if (! $polygon instanceof Polygon) {
            throw new InvalidArgumentException("The boundary must be a GeoJSON polygon.");
        }

        return [$this->column => bin2hex((new EwkbWriter)->write($polygon))];
    }
}
