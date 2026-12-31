<?php

namespace App\Models;

use App\Casts\GeoPolygonCast;
use App\Traits\HasBoundary;
use Database\Factories\PlotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $farm_id
 * @property string $title
 * @property ?array $boundary
 * @property-read ?float $area Area in hectares.
 * @property string $soil
 * @property ?array $metadata
 */
class Plot extends Model
{
    use HasBoundary;

    /** @use HasFactory<PlotFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        "farm_id",
        "title",
        "boundary",
        "soil",
        "metadata",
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
