<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\User\GidType;
use App\Enums\User\Type;
use App\Traits\BaseModel;
use App\Traits\HasAddress;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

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
 * @property AccountStatus $status
 * @property ?GidType $gid_type
 * @property ?string $gid
 * @property-read ?Address $address
 * @property-read ?Type $farmer_type
 * @property-read string $fullname
 * @property-read ?Organization $organization
 * @property-read Collection<int, Organization> $organizations
 */
class User extends Authenticatable
{
    use BaseModel;
    use HasAddress;
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;

    /** @var array<int, string> */
    protected $guarded = [
        "id",
        "updated_at",
        "created_at",
        "deleted_at",
        "remember_token",
        "status",
    ];

    /** @var array<int, string> */
    protected $hidden = ["password", "remember_token", "gid", "gid_type", "address"];

    protected function casts(): array
    {
        return [
            "email_verified_at" => "datetime",
            "phone_verified_at" => "datetime",
            "status"            => AccountStatus::class,
            "password"          => "hashed",
            "gid"               => "encrypted",
            "gid_type"          => GidType::class,
        ];
    }

    public function pendingContact(): ?string
    {
        if ($this->email && ! $this->email_verified_at) {
            return "email";
        }

        return $this->phone && ! $this->phone_verified_at ? "phone" : null;
    }

    public function farms(): MorphMany
    {
        return $this->morphMany(Farm::class, "farmable");
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class);
    }

    public function organization(): Attribute
    {
        return Attribute::get(fn (): ?Organization => $this->relationLoaded("organizations")
            ? $this->organizations->first()
            : $this->organizations()->first())->withoutObjectCaching();
    }

    public function farmerType(): Attribute
    {
        return Attribute::get(function (): ?Type {
            if ($this->organization) {
                return Type::ORGANIZATIONAL;
            }

            return $this->gid_type ? Type::INDIVIDUAL : null;
        })->withoutObjectCaching();
    }

    public function canSetupProfile(): bool
    {
        return ! $this->isSuspended()
            && $this->email && $this->email_verified_at
            && $this->phone && $this->phone_verified_at
            && $this->gid_type === null
            && $this->farmer_type === null;
    }

    public function canConvertToOrganization(): bool
    {
        return $this->farmer_type === Type::INDIVIDUAL && ! $this->organization;
    }

    public function fullname(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trim($this->firstname . " " . $this->lastname),
        );
    }

    public function isSuspended(): bool
    {
        return $this->status !== AccountStatus::ACTIVE;
    }
}
