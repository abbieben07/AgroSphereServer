<?php

namespace App\Providers;

use App\Events\Invite\SendEvent;
use App\Listeners\Invite\SendListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        SendEvent::class => [
            SendListener::class,
        ],
    ];

    protected $subscribe = [];

    public function boot() {}

    public function shouldDiscoverEvents()
    {
        return true;
    }
}
