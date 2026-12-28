<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\Area;
use App\Models\State;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Address> */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            "addressable_type" => User::class,
            "addressable_id"   => User::factory(),
            "street"           => fake()->streetAddress(),
            "city"             => fake()->city(),
            "area_id"          => function (): string {
                $state = State::create(["code" => fake()->unique()->bothify("ST-#####"), "label" => fake()->city()]);

                return $state->areas()->create(["code" => fake()->unique()->bothify("AR-#####"), "label" => fake()->city()])->id;
            },
            "state_id" => fn (array $attributes): string => Area::findOrFail($attributes["area_id"])->state->id,
        ];
    }
}
