<?php

namespace App\Models;

use App\Traits\BaseModel;
use App\Traits\HasSlugs;
use Database\Factories\StateFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Summary of State
 *
 * @property string $title
 * @property-read Collection<int, Area> $areas
 * @property-read Collection<int, Farm> $farms
 */
class State extends Model
{
    use BaseModel;

    /** @use HasFactory<StateFactory> */
    use HasFactory;

    use HasSlugs;

    protected $guarded = [
        "id",
        "updated_at",
        "created_at",
        "deleted_at",
    ];

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class, "state_code", "code");
    }

    public function addresses(): HasManyThrough
    {
        return $this->hasManyThrough(Address::class, Area::class);
    }

    public function farms(): HasManyThrough
    {
        return $this->hasManyThrough(Farm::class, Area::class);
    }
}
