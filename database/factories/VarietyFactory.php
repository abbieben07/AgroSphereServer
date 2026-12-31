<?php

namespace Database\Factories;

use App\Models\Crop;
use App\Models\Variety;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Variety> */
class VarietyFactory extends Factory
{
    public function definition(): array
    {
        return [
            "crop_id" => Crop::inRandomOrder()->value("id") ?? Crop::factory(),
            "name"    => "Variety " . fake()->unique()->numerify("####"),
            "code"    => fake()->unique()->bothify("V-????-####"),
        ];
    }
}
