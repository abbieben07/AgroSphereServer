<?php

namespace App\Models;

use App\Enums\Admin\Role;
use App\Traits\BaseModel;
use App\Traits\HasRoutes;
use App\Traits\HasSlugs;
use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property Role $role
 * @property int $id
 * @property string $firstname
 * @property string $lastname
 * @property-read string $fullname
 * @property string $email
 * @property string $password
 * @property ?Carbon $suspended_at
 */
class Admin extends Authenticatable
{
    use BaseModel;

    /** @use HasFactory<AdminFactory> */
    use HasFactory;

    use HasRoutes;
    use HasSlugs;
    use Notifiable;

    protected $guarded = [
        "id",
        "updated_at",
        "created_at",
        "deleted_at",
    ];

    protected $attributes = ["role" => Role::MANAGER->value];

    protected $hidden = [
        "password",
        "remember_token",
    ];

    protected function casts(): array
    {
        return [
            "role"         => Role::class,
            "password"     => "hashed",
            "suspended_at" => "datetime",
        ];
    }

    public function fullname(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->firstname . " " . $this->lastname));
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
