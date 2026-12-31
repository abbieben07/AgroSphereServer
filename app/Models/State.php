<?php

namespace App\Models;

use Database\Factories\StateFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class State extends Model
{
    /** @use HasFactory<StateFactory> */
    use HasFactory;

    use HasUlids;

    protected $fillable = [
        "code",
        "label",
        "enabled",
    ];

    protected $attributes = [
        "enabled" => true,
    ];

    protected function casts(): array
    {
        return [
            "enabled" => "boolean",
        ];
    }

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class, "state_code", "code");
    }

    public function addresses(): HasManyThrough
    {
        return $this->hasManyThrough(Address::class, Area::class, "state_code", "area_id", "code", "id");
    }

    public function farms(): HasManyThrough
    {
        return $this->hasManyThrough(Farm::class, Area::class, "state_code", "area_id", "code", "id");
    }
}
