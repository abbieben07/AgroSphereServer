<?php

namespace App\Models;

use App\Traits\HasAddress;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * A registered farming organisation identified by its CAC number.
 *
 * @property int $id
 * @property string $title
 * @property string $cac
 * @property string $email
 * @property string $phone
 * @property ?string $website
 * @property-read ?Address $address
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read Collection<int, User> $users
 */
class Organization extends Model
{
    use HasAddress;

    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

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

    public function farms(): MorphMany
    {
        return $this->morphMany(Farm::class, "farmable");
    }
}
