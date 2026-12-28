<?php

namespace App\Providers;

use App\Enums\User\Role;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [];

    public function boot()
    {
        $this->registerPolicies();

        Gate::define("viewPulse", fn (?User $user) => $user?->hasRole(Role::ADMIN) or $this->app->environment("local"));
        Gate::define("viewWebTinker", fn (?User $user) => $user?->hasRole(Role::ADMIN) or $this->app->environment("local"));

        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            if (($arguments[0] ?? null) instanceof Project && in_array($ability, ["check", "approve", "validate", "review"], true)) {
                return null;
            }

            return $user->hasAnyRole([Role::ADMIN, Role::MANAGER]) ?: null;
        });
    }
}
