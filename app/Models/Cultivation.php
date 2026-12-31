<?php

namespace App\Models;

use App\Casts\GeoPolygonCast;
use App\Traits\HasBoundary;
use Database\Factories\CultivationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $farm_id
 * @property ?int $plot_id
 * @property int $crop_id
 * @property ?int $variety_id
 * @property int $season_id
 * @property ?array $boundary
 * @property-read ?float $area Area in hectares.
 * @property ?string $planting_method
 * @property ?string $irrigation_method
 * @property ?Carbon $planted_at
 * @property ?Carbon $expected_harvest_at
 * @property ?Carbon $harvested_at
 * @property ?string $expected_yield
 * @property ?string $actual_yield
 * @property string $status
 * @property ?array $metadata
 */
class Cultivation extends Model
{
    use HasBoundary;

    /** @use HasFactory<CultivationFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        "farm_id",
        "plot_id",
        "crop_id",
        "variety_id",
        "season_id",
        "boundary",
        "planting_method",
        "irrigation_method",
        "planted_at",
        "expected_harvest_at",
        "harvested_at",
        "expected_yield",
        "actual_yield",
        "status",
        "metadata",
    ];

    protected $attributes = [
        "status" => "planned",
    ];

    protected function casts(): array
    {
        return [
            "boundary"            => GeoPolygonCast::class,
            "planted_at"          => "date",
            "expected_harvest_at" => "date",
            "harvested_at"        => "date",
            "expected_yield"      => "decimal:8",
            "actual_yield"        => "decimal:8",
            "metadata"            => "array",
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class);
    }

    public function variety(): BelongsTo
    {
        return $this->belongsTo(Variety::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }
}
