<?php

namespace App\Traits;

use Spatie\Sluggable\HasSlug as Sluggable;
use Spatie\Sluggable\SlugOptions;

/**
 * Slug
 *
 * @property string $slug
 */
trait HasSlugs
{
    use Sluggable;

    public function resolveRouteBinding($value, $field = "slug")
    {
        return $this->where($field, $value)->firstOrFail();
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom("title")
            ->saveSlugsTo("slug");
    }

    public function getRouteKeyName()
    {
        return "slug";
    }
}
