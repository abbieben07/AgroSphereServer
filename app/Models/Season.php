<?php

namespace App\Models;

use Database\Factories\SeasonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property string $name
 * @property int $year
 * @property string $type
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property ?string $description
 * @property ?array $metadata
 */
class Season extends Model
{
    /** @use HasFactory<SeasonFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        "name",
        "year",
        "type",
        "starts_at",
        "ends_at",
        "description",
        "metadata",
    ];

    protected function casts(): array
    {
        return [
            "year"      => "integer",
            "starts_at" => "date",
            "ends_at"   => "date",
            "metadata"  => "array",
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Season $season): void {
            if ($season->ends_at->isBefore($season->starts_at)) {
                throw ValidationException::withMessages(["ends_at" => "The season cannot end before it starts."]);
            }
        });
    }

    public function cultivations(): HasMany
    {
        return $this->hasMany(Cultivation::class);
    }
}
