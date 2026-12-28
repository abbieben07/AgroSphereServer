<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Spatie\Health\Checks\Checks\DatabaseCheck;
use Spatie\Health\Checks\Checks\OptimizedAppCheck;
use Spatie\Health\Checks\Checks\RedisCheck;
use Spatie\Health\Checks\Checks\UsedDiskSpaceCheck;
use Spatie\Health\Facades\Health;

class HealthServiceProvider extends ServiceProvider
{
    public function register()
    {
        Health::checks([
            UsedDiskSpaceCheck::new(),
            DatabaseCheck::new(),
            RedisCheck::new(),
            DatabaseCheck::new(),
            OptimizedAppCheck::new(),
            // CpuLoadCheck::new()->failWhenLoadIsHigherInTheLast5Minutes(2.0)->failWhenLoadIsHigherInTheLast15Minutes(1.5),
        ]);
    }
}
