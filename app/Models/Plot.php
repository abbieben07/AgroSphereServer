<?php

namespace App\Models;

use App\Casts\GeoPolygonCast;
use App\Traits\BaseModel;
use App\Traits\HasBoundary;
use App\Traits\HasRoutes;
use Database\Factories\PlotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $farm_id
 * @property-read Farm|null $farm
 * @property string $title
 * @property ?array $boundary
 * @property-read ?float $area Area in hectares.
 * @property string $soil
 * @property ?array $metadata
 */
class Plot extends Model
{
    use BaseModel;
    use HasBoundary;

    /** @use HasFactory<PlotFactory> */
    use HasFactory;

    use HasRoutes;

    protected $guarded = [
        "id",
        "updated_at",
        "created_at",
        "deleted_at",
    ];

    protected function casts(): array
    {
        return [
            "boundary"  => GeoPolygonCast::class,
            "metadata"  => "array",
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function cultivations(): HasMany
    {
        return $this->hasMany(Cultivation::class);
    }
}
