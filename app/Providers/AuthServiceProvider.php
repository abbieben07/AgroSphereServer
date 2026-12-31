<?php

namespace App\Providers;

use App\Enums\Admin\Role;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [];

    public function boot()
    {
        $this->registerPolicies();

        Gate::define("manageAdmins", fn (Admin $admin): bool => $admin->hasRole(Role::ADMIN));
        Gate::define("viewPulse", fn (Admin|User|null $user): bool => ($user instanceof Admin && $user->hasRole(Role::ADMIN)) || $this->app->environment("local"));
        Gate::define("viewWebTinker", fn (Admin|User|null $user): bool => ($user instanceof Admin && $user->hasRole(Role::ADMIN)) || $this->app->environment("local"));

        Gate::before(fn (Admin|User $user): ?bool => $user instanceof Admin && $user->hasRole(Role::ADMIN) ? true : null);
    }
}
