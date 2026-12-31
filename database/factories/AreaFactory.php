<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Area> */
class AreaFactory extends Factory
{
    public function definition(): array
    {
        return [
            "code"       => fake()->unique()->bothify("AR-#####"),
            "label"      => fake()->city(),
            "state_code" => fn (): string => State::inRandomOrder()->value("code") ?? State::factory()->create()->code,
        ];
    }
}
