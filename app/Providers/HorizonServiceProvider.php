<?php

namespace App\Providers;

use App\Enums\User\Role;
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
        Gate::define("viewHorizon", fn (?User $user) => $user?->hasRole(Role::ADMIN) or $this->app->environment("local"));
    }
}
