<?php

namespace App\Models;

use App\Traits\HasAddress;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A registered farming organisation identified by its CAC number.
 *
 * @property string $id
 * @property string $title
 * @property string $cac
 * @property-read ?Address $address
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read Collection<int, User> $users
 */
class Organization extends Model
{
    use HasAddress;
    use HasUlids;

    /** @var array<int, string> */
    protected $guarded = [
        "id",
        "created_at",
        "updated_at",
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class);
    }
}
