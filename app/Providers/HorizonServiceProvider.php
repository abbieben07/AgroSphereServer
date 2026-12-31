<?php

namespace App\Providers;

use App\Enums\Admin\Role;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        // Horizon::routeSmsNotificationsTo("15556667777");
        Horizon::routeMailNotificationsTo("abbieben07@gmail.com");
        // Horizon::routeSlackNotificationsTo("slack-webhook-url", "#channel");

        Horizon::night();
    }

    /**
     * Register the Horizon gate.
     *
     * This gate determines who can access Horizon in non-local environments.
     *
     * @return void
     */
    protected function gate()
    {
        Gate::define("viewHorizon", fn (Admin|User|null $user): bool => ($user instanceof Admin && $user->hasRole(Role::ADMIN)) || $this->app->environment("local"));
    }
}
