<?php

namespace App\Models;

use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $street
 * @property ?string $city
 * @property ?string $area_id
 * @property-read ?Area $area
 * @property-read ?State $state
 * @property string $addressable_type
 * @property int $addressable_id
 * @property-read Farm|Organization|User $addressable
 */
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $guarded = [
        "id",
        "updated_at",
        "created_at",
        "deleted_at",
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function state(): HasOneThrough
    {
        return $this->hasOneThrough(State::class, Area::class, "id", "code", "area_id", "state_code");
    }

    public function addressable(): MorphTo
    {
        return $this->morphTo();
    }
}
