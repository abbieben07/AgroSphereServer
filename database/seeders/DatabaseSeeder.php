<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment("local", "testing")) {
            $this->call([
                StateSeeder::class,
                // AreaSeeder::class,

                AdminSeeder::class,
                UserSeeder::class,
                OrganizationSeeder::class,
                AddressSeeder::class,

                FarmSeeder::class,
                PlotSeeder::class,

                CropSeeder::class,
                VarietySeeder::class,
                SeasonSeeder::class,

                CultivationSeeder::class,
            ]);
        }
    }
}
