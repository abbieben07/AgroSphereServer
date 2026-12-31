<?php

namespace App\Models;

use Database\Factories\AreaFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    /** @use HasFactory<AreaFactory> */
    use HasFactory;

    use HasUlids;

    protected $fillable = [
        "code",
        "state_code",
        "label",
        "estimate_lat",
        "estimate_lon",
        "enabled",
    ];

    protected $attributes = [
        "enabled" => true,
    ];

    protected function casts(): array
    {
        return [
            "estimate_lat" => "decimal:7",
            "estimate_lon" => "decimal:7",
            "enabled"      => "boolean",
        ];
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, "state_code", "code");
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class);
    }
}
