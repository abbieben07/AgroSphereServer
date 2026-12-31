<?php

namespace App\Models;

use App\Traits\BaseModel;
use App\Traits\HasSlugs;
use Database\Factories\AreaFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Summary of Area
 *
 * @property string $title
 * @property-read State $state
 * @property-read Collection<int, Farm> $farms
 * @property-read Collection<int, Address> $addresses
 */
class Area extends Model
{
    use BaseModel;

    /** @use HasFactory<AreaFactory> */
    use HasFactory;

    use HasSlugs;

    protected $guarded = [
        "id",
        "updated_at",
        "created_at",
        "deleted_at",
    ];

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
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
