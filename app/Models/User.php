<?php

namespace App\Models;

use App\Enums\User\GidType;
use App\Enums\User\Role;
use App\Enums\User\Type;
use App\Traits\BaseModel;
use App\Traits\HasAddress;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * The personal account used by individual farmers and organisation members.
 *
 * @property int $id
 * @property string $firstname
 * @property ?string $lastname
 * @property ?string $email
 * @property ?Carbon $email_verified_at
 * @property ?string $phone
 * @property ?Carbon $phone_verified_at
 * @property string $password
 * @property ?string $remember_token
 * @property ?Carbon $suspended_at
 * @property Role $role
 * @property ?GidType $gid_type
 * @property ?string $gid
 * @property-read ?Address $address
 * @property-read ?Type $farmer_type
 * @property-read string $fullname
 * @property-read ?Individual $individual
 * @property-read ?Organization $organization
 * @property-read Collection<int, Organization> $organizations
 */
class User extends Authenticatable
{
    use BaseModel;
    use HasAddress;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;

    /** @var array<int, string> */
    protected $guarded = [
        "id",
        "updated_at",
        "created_at",
        "remember_token",
        "suspended_at",
    ];

    /** @var array<int, string> */
    protected $hidden = ["password", "remember_token", "gid", "gid_type", "address"];

    /** @var array<string, mixed> */
    protected $attributes = [
        "role" => Role::FARMER->value,
    ];

    protected function casts(): array
    {
        return [
            "email_verified_at" => "datetime",
            "phone_verified_at" => "datetime",
            "suspended_at"      => "datetime",
            "password"          => "hashed",
            "role"              => Role::class,
            "gid"               => "encrypted",
            "gid_type"          => GidType::class,
        ];
    }

    public function address(): MorphOne
    {
        return $this->morphOne(Address::class, "addressable");
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class);
    }

    public function organization()
    {
        return $this->organizations()->first();
    }

    public function fullname(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trim($this->firstname . " " . $this->lastname),
        );
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function hasRole(Role|array $role): bool
    {
        return is_array($role) ? $this->hasAnyRole($role) : $this->role === $role;
    }
}
