<?php

namespace App\Providers;

use App\Enums\Admin\Role;
use App\Models\Admin;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Laravel\Telescope\IncomingEntry;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

class TelescopeServiceProvider extends TelescopeApplicationServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        Telescope::night();

        $this->hideSensitiveRequestDetails();

        Telescope::filter(function (IncomingEntry $entry) {

            if ($entry->type === "client-request" && str_contains($entry->content["uri"] ?? "", "127.0.0.1:13714")) {
                return false;
            }

            if (config("telescope.enabled")) {
                return true;
            }

            return $entry->isReportableException() || $entry->isFailedRequest() || $entry->isFailedJob() || $entry->isScheduledTask() || $entry->hasMonitoredTag();
        });

        Telescope::tag(fn (IncomingEntry $entry) => $entry->type === "request" ? ["status:{$entry->content["response_status"]}", "uri:{$entry->content["uri"]}"] : []);

        Telescope::filterBatch(function (Collection $entries) {
            if (config("telescope.enabled")) {
                return true;
            }

            return $entries->contains(function ($entry) {
                return $entry->isReportableException() || $entry->isFailedJob() || $entry->isScheduledTask() || $entry->isSlowQuery() || $entry->hasMonitoredTag();
            });
        });
    }

    /**
     * Prevent sensitive request details from being logged by Telescope.
     *
     * @return void
     */
    protected function hideSensitiveRequestDetails()
    {
        Telescope::hideRequestParameters([
            "_token", "token", "challenge_id", "verification_token", "code", "password", "password_confirmation", "current_password",
            "gid", "gid_type", "address", "organization", "phone", "email",
        ]);

        Telescope::hideRequestHeaders(["authorization", "cookie", "x-csrf-token", "x-xsrf-token"]);
        Telescope::hideResponseParameters(["token", "challenge_id", "verification_token"]);
    }

    /**
     * Register the Telescope gate.
     *
     * This gate determines who can access Telescope in non-local environments.
     *
     * @return void
     */
    protected function gate()
    {
        Gate::define("viewTelescope", fn (?Admin $admin): bool => $admin?->hasRole(Role::ADMIN) || $this->app->environment("local"));
    }
}
