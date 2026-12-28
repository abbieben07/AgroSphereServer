<?php

namespace App\Traits;

use App\Casts\GeoPointCast;
use App\Enums\Team\Role;
use App\Enums\Transaction\Narration;
use App\Enums\Transaction\Status;
use App\Events\Company\ActivationEvent;
use App\Models\Account;
use App\Models\Team;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Propaganistas\LaravelPhone\Casts\E164PhoneNumberCast;
use Propaganistas\LaravelPhone\PhoneNumber;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property string $title
 * @property ?string $email
 * @property ?string $email_alt
 * @property ?string|PhoneNumber $phone
 * @property string $cac_number
 * @property string $physical_address
 * @property string $mailing_address
 * @property-read User $user
 * @property-read Collection<int, User> $members
 * @property-read Collection<int, User> $admins
 * @property-read Collection<int, User> $users
 * @property-read Collection<int, Team> $teams
 * @property-read ?Account $account
 */
trait TeamTrait
{
    use BaseModel;
    use HasActivities;
    use HasFactory;
    use HasRoutes;
    use HasSlugs;
    use InteractsWithMedia;
    use Searchable;

    public function toSearchableArray(): array
    {
        return [
            "id"    => (int) $this->id,
            "title" => $this->title,
            "email" => $this->email,
            "phone" => $this->phone,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection("logo")
            ->acceptsMimeTypes([
                "image/jpeg",
                "image/png",
                "image/gif",
            ])->useFallbackUrl("https://png.pngtree.com/png-clipart/20220928/original/pngtree-business-company-logo-design-template-png-image_8640319.png")
            ->singleFile();
    }

    protected function baseCasts(): array
    {
        return [
            "phone"    => E164PhoneNumberCast::class,
            "location" => GeoPointCast::class,
        ];
    }

    public ?Media $logo {
        get {
            return $this->getFirstMedia("logo");
        }
    }

    public function isActivated(): bool
    {
        return $this->transactions()
            ->where("narration", Narration::REGISTRATION)
            ->whereNotNull("verified_at")
            ->where("status", Status::SUCCESSFUL)
            ->exists();
    }

    public function hasPendingActivation(): bool
    {
        return $this->transactions()
            ->where("narration", Narration::REGISTRATION)
            ->whereNull("verified_at")
            ->exists();
    }

    public function isSetupSkipped(): bool
    {
        return cache()->get("setup:skip:{$this->model}:{$this->id}", false);
    }

    public function isSetup(): bool
    {
        return cache()->get("setup:{$this->model}:{$this->id}", false);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function members(): BelongsToMany
    {
        return $this->users()->wherePivot("role", Role::MEMBER);
    }

    public function admins(): BelongsToMany
    {
        return $this->users()->wherePivot("role", Role::ADMIN);
    }

    public function account(): MorphOne
    {
        return $this->morphOne(Account::class, "accountable");
    }

    public function logo(): MorphOne
    {
        return $this->morphMany(Media::class, "model")->one()->ofMany(["id" => "max"], fn ($query) => $query->where("collection_name", "logo"));
    }

    public ?User $admin {
        get {
            return $this->admins->first();
        }
    }

    public function users(): MorphToMany
    {
        return $this->morphToMany(User::class, "groupable", "team")->as("team")->withPivot("role");
    }

    public function teams(): MorphMany
    {
        return $this->morphMany(Team::class, "groupable");
    }

    public function transactions(): HasManyThrough
    {
        // Transactions belonging to users attached to this groupable via the team pivot
        return $this->hasManyThrough(
            Transaction::class,
            Team::class,
            "groupable_id", // Foreign key on Team table referencing this model
            "user_id",      // Foreign key on Transaction table referencing User
            "id",           // Local key on this model
            "user_id"       // Local key on Team (the user id)
        )
            ->where("team.groupable_type", $this->getMorphClass())
            ->withoutGlobalScopes();
    }

    public function service(Transaction $transaction): void
    {
        if ($transaction->narration === Narration::REGISTRATION) {
            // $this->touch("activated_at");
            ActivationEvent::dispatch($this);
        }
    }
}
