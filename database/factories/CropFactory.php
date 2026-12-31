<?php

namespace Database\Factories;

use App\Models\Crop;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Crop> */
class CropFactory extends Factory
{
    public function definition(): array
    {
        return [
            "name" => fake()->randomElement(["Maize", "Rice", "Cassava", "Cowpea"]),
            "code" => fake()->unique()->bothify("C-????-####"),
        ];
    }
}
