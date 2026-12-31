<?php

namespace App\Models;

use Database\Factories\VarietyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $crop_id
 * @property string $name
 * @property string $code
 * @property ?int $maturity_days
 * @property ?string $yield_potential
 * @property ?string $drought_tolerance
 * @property ?array $disease_resistance
 * @property ?array $pest_resistance
 * @property ?string $description
 * @property ?array $metadata
 */
class Variety extends Model
{
    /** @use HasFactory<VarietyFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        "crop_id",
        "name",
        "code",
        "maturity_days",
        "yield_potential",
        "drought_tolerance",
        "disease_resistance",
        "pest_resistance",
        "description",
        "metadata",
    ];

    protected function casts(): array
    {
        return [
            "maturity_days"      => "integer",
            "yield_potential"    => "decimal:8",
            "disease_resistance" => "array",
            "pest_resistance"    => "array",
            "metadata"           => "array",
        ];
    }

    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class);
    }

    public function cultivations(): HasMany
    {
        return $this->hasMany(Cultivation::class);
    }
}
