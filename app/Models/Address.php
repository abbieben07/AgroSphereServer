<?php

namespace App\Models;

use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property string $id
 * @property string $street
 * @property ?string $city
 * @property ?string $area_id
 * @property ?string $state_id
 * @property-read ?Area $area
 * @property-read ?State $state
 * @property string $addressable_type
 * @property string $addressable_id
 * @property-read Farm|Organization|User $addressable
 */
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory;

    use HasUlids;

    protected $fillable = ["street", "city", "area_id", "state_id"];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function addressable(): MorphTo
    {
        return $this->morphTo();
    }
}
