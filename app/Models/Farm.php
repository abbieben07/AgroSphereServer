<?php

namespace App\Models;

use App\Casts\GeoPolygonCast;
use App\Traits\BaseModel;
use App\Traits\HasAddress;
use App\Traits\HasRoutes;
use App\Traits\HasSlugs;
use Database\Factories\FarmFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property string $title
 * @property array $location
 * @property-read User|Organization|null $farmable
 * @property-read Area $area
 * @property-read Collection<int, Plot> $plots
 * @property-read Collection<int, Crop> $crops
 * @property-read Collection<int, Cultivation> $cultivations
 */
class Farm extends Model
{
    use BaseModel;
    use HasAddress;

    /** @use HasFactory<FarmFactory> */
    use HasFactory;

    use HasRoutes;
    use HasSlugs;

    protected $guarded = [
        "id",
        "updated_at",
        "created_at",
        "deleted_at",
    ];

    protected function casts(): array
    {
        return [
            "location" => GeoPolygonCast::class . ":location",
        ];
    }

    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class);
    }

    public function cultivations(): HasManyThrough
    {
        return $this->hasManyThrough(Cultivation::class, Plot::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function farmable(): MorphTo
    {
        return $this->morphTo();
    }
}
