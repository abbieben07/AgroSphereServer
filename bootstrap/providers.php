<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuthServiceProvider;
use App\Providers\BladeServiceProvider;
use App\Providers\EventServiceProvider;
use App\Providers\FakerServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\HorizonServiceProvider;
use App\Providers\MacroServiceProvider;
use App\Providers\PasswordResetServiceProvider;
use App\Providers\RouteServiceProvider;
use App\Providers\TelescopeServiceProvider;
use App\Providers\ValidationServiceProvider;
use Bugsnag\BugsnagLaravel\BugsnagServiceProvider;

return [

    AppServiceProvider::class,
    AuthServiceProvider::class,
    BladeServiceProvider::class,
    // App\Providers\BroadcastServiceProvider::class,
    EventServiceProvider::class,
    FortifyServiceProvider::class,
    HorizonServiceProvider::class,
    MacroServiceProvider::class,
    RouteServiceProvider::class,
    TelescopeServiceProvider::class,
    PasswordResetServiceProvider::class,
    // ValidationServiceProvider::class,
    FakerServiceProvider::class,
    // App\Providers\NotificationServiceProvider::class,

    BugsnagServiceProvider::class,
];
