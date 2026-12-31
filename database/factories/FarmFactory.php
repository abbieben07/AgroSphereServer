<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\Farm;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Farm> */
class FarmFactory extends Factory
{
    public function definition(): array
    {
        $longitude = fake()->longitude(3.89, 3.94);
        $latitude  = fake()->latitude(7.40, 7.44);

        $owner = Organization::doesntHave("farms")->inRandomOrder()->first()
            ?? User::doesntHave("organizations")->doesntHave("farms")->inRandomOrder()->first()
            ?? Organization::inRandomOrder()->first()
            ?? User::doesntHave("organizations")->inRandomOrder()->first();

        return [
            "title"         => fake()->company() . " Farm",
            "farmable_type" => $owner?->getMorphClass() ?? User::class,
            "farmable_id"   => $owner?->id ?? User::factory(),
            "area_id"       => $owner?->address?->area_id ?? Area::inRandomOrder()->value("id") ?? Area::factory(),
            "location"      => [
                "type"        => "Polygon",
                "coordinates" => [[
                    [$longitude, $latitude],
                    [$longitude + 0.001, $latitude],
                    [$longitude + 0.001, $latitude + 0.001],
                    [$longitude, $latitude + 0.001],
                    [$longitude, $latitude],
                ]],
            ],
        ];
    }
}
