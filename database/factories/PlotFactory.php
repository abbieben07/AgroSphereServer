<?php

namespace Database\Factories;

use App\Enums\Plot\Soil;
use App\Models\Farm;
use App\Models\Plot;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plot> */
class PlotFactory extends Factory
{
    public function definition(): array
    {
        return [
            "farm_id" => Farm::inRandomOrder()->value("id") ?? Farm::factory(),
            "title"   => "Plot " . fake()->unique()->numerify("####"),
            "soil"    => fake()->randomElement(Soil::values()),
        ];
    }
}
