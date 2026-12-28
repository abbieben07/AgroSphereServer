<?php

namespace App\Providers;

use App\Custom\Faker;
use Faker\Factory as FakerFactory;
use Faker\Generator as FakerGenerator;
use Illuminate\Support\ServiceProvider;

class FakerServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(FakerGenerator::class, function ($app) {
            $faker = FakerFactory::create();
            $faker->addProvider(new Faker($faker));

            return $faker;
        });
    }
}
