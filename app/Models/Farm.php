<?php

namespace App\Models;

use App\Enums\FarmStatus;
use App\Traits\HasAddress;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Farm extends Model
{
    use HasAddress;
    use HasUlids;

    protected $fillable = [
        "name",
        "type_code",
        "state_code",
        "area_code",
        "declared_area_ha",
        "entered_area",
        "entered_unit",
        "lat",
        "lon",
        "accuracy_m",
        "status",
    ];

    protected $attributes = [
        "status"  => "active",
        "version" => 1,
    ];

    protected function casts(): array
    {
        return [
            "declared_area_ha" => "decimal:8",
            "entered_area"     => "decimal:8",
            "lat"              => "decimal:7",
            "lon"              => "decimal:7",
            "accuracy_m"       => "decimal:8",
            "status"           => FarmStatus::class,
            "version"          => "integer",
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function individual(): BelongsTo
    {
        return $this->belongsTo(Individual::class, "user_id");
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function owner(): Attribute
    {
        return Attribute::make(
            get: fn (): User|Organization|null => $this->user_id !== null ? $this->user : $this->organization,
        )->withoutObjectCaching();
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, "state_code", "code");
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, "area_code", "code");
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
