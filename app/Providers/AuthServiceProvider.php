<?php

namespace App\Providers;

use App\Enums\User\Role;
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

        Gate::before(fn (User $user): ?bool => $user->hasRole(Role::ADMIN) ? true : null);
    }
}
