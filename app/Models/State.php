<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class State extends Model
{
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

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class, "state_code", "code");
    }
}
