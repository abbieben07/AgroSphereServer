<?php

namespace App\Providers;

use App\Events\Invite\SendEvent;
use App\Listeners\Auth\LoginListener;
use App\Listeners\Invite\SendListener;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        SendEvent::class => [
            SendListener::class,
        ],
        Login::class => [
            LoginListener::class,
        ],
    ];

    protected $subscribe = [];

    public function boot() {}

    public function shouldDiscoverEvents()
    {
        return true;
    }
}
