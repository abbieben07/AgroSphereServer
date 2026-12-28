<?php

namespace App\Traits;

use App\Models\Catalog;
use App\Models\Entry;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Fluent;

/**
 * @property-read Entry $entry
 * @property-read Catalog $catalog
 * @property-read string $model
 * @property-read ?Fluent $url
 */
trait HasCatalog
{
    use BaseModel;
    use HasActivities;
    use HasRoutes;

    public function getUrlAttribute(): ?Fluent
    {
        if (is_null($this->id)) {
            return null;
        }

        $single = route("catalog.page.entry.{$this->model}.single", [
            $this->model => $this->id,
            "catalog" => $this->entry->catalog->id,
            "entry" => $this->entry->id,
        ]);

        $update = route("catalog.page.entry.{$this->model}.update", [
            $this->model => $this->id,
            "catalog" => $this->entry->catalog->id,
            "entry" => $this->entry->id,
        ]);

        $url = new Fluent(["single" => $single, "update" => $update]);

        return $url;
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class);
    }

    public function catalog(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->entry?->catalog
        );
    }
}
