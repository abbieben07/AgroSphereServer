<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasBoundary
{
    protected function area(): Attribute
    {
        return Attribute::get(function (): ?float {
            $boundary = $this->getAttributes()["boundary"] ?? null;

            if ($boundary === null) {
                return null;
            }

            return (float) $this->getConnection()->scalar("SELECT ST_Area(?::geography) / 10000", [$boundary]);
        });
    }
}
