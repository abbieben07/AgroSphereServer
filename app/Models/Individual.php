<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An individual farmer profile keyed by the account it belongs to.
 *
 * @property int $user_id
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read User $user
 */
class Individual extends Model
{
    /** @var string */
    protected $primaryKey = "user_id";

    /** @var bool */
    public $incrementing = false;

    /** @var array<int, string> */
    protected $guarded = [
        "user_id",
        "created_at",
        "updated_at",
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class, "user_id");
    }
}
