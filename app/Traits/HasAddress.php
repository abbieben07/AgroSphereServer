<?php

namespace App\Traits;

use App\Models\Address;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** @property-read ?Address $address */
trait HasAddress
{
    public static function bootHasAddress(): void
    {
        static::deleted(function (self $owner): void {
            if (! method_exists($owner, "isForceDeleting") || $owner->isForceDeleting()) {
                $owner->address()->delete();
            }
        });
    }

    public function address(): MorphOne
    {
        return $this->morphOne(Address::class, "addressable");
    }
}
