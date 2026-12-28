<?php

namespace App\Casts;

use Brick\Geo\Io\EwkbReader;
use Brick\Geo\Io\EwkbWriter;
use Brick\Geo\Point;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

class GeoPointCast implements CastsAttributes
{
    /**
     * Cast the given value.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if (is_null($value)) {
            return null;
        }

        // Postgres often stores EWKB as a hex string prefixed with "\\x"
        if (is_string($value)) {
            $v = $value;

            if (str_starts_with($v, "\\x")) {
                $v = substr($v, 2);
            }

            // If it looks like hex, convert to binary
            if (preg_match("/^[0-9a-fA-F]+$/", $v)) {
                $bin = hex2bin($v);
                $result = Point::fromBinary($bin);

                return $result;
            }

            // Otherwise try reading as WKT
            return Point::fromText($v);
        }

        // If it's already binary
        if (! is_string($value) && is_scalar($value)) {
            return Point::fromBinary((new EwkbReader)->read($value));
        }

        // arrays like [lng, lat]
        if (is_array($value)) {
            return Point::fromText("POINT(".implode(" ", $value).")");
        }

        return null;
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if (is_null($value)) {
            return null;
        }

        // When running tests with the sqlite driver, avoid returning a DB raw
        // expression calling PostGIS functions. Instead store the WKT string
        // directly so inserts succeed on sqlite (no PostGIS available).
        if (config("database.default") === "sqlite") {
            if (is_string($value)) {
                return $value;
            }

            if (is_array($value)) {
                return "POINT(".implode(" ", $value).")";
            }
            // If it's an object (Point), we'll fall through and try to convert
            // below; otherwise return null.
        }

        try {
            $point = null;

            if ($value instanceof Point) {
                $point = $value;
            } elseif (is_string($value)) {
                // Accept WKT or hex prefixed with \x
                $v = $value;
                if (str_starts_with($v, "\\x")) {
                    $v = substr($v, 2);
                    $bin = hex2bin($v);
                    $point = Point::fromBinary((new EwkbReader)->read($bin));
                } elseif (preg_match("/^[0-9a-fA-F]+$/", $v)) {
                    // hex string without prefix
                    $bin = hex2bin($v);
                    $point = Point::fromBinary((new EwkbReader)->read($bin));
                } else {
                    $point = Point::fromText($v);
                }
            } elseif (is_array($value)) {
                $point = Point::fromText("POINT(".implode(" ", $value).")");
            }

            if ($point instanceof Point) {
                // Write as EWKB binary
                $writer = new EwkbWriter;
                $bin = $writer->write($point);

                // Return a DB expression converting EWKB hex into a geometry value.
                // ST_GeomFromEWKB accepts EWKB bytes; we pass hex prefixed with \x.
                $hex = bin2hex($bin);

                return DB::raw("ST_GeomFromEWKB('\\x{$hex}')");
            }
        } catch (Throwable $e) {
            // fall through
        }

        return null;
    }
}
