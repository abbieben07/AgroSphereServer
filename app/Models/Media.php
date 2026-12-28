<?php

namespace App\Models;

use App\Traits\SimpleModel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;


/**
 *
 * @property-read string $url
 */
class Media extends SpatieMedia
{
    use HasFactory;
    use SimpleModel;


    public function url() : Attribute
    {
        return Attribute::make(
            get: fn () => app()->environment([ "development", "staging", "production" ]) ? $this->getTemporaryUrl($this->now()->addHour()) : $this->getUrl()
        );
    }


    public function now() : Carbon
    {
        if (Carbon::hasTestNow())
            Carbon::setTestNow();

        return Carbon::now();
    }

}
